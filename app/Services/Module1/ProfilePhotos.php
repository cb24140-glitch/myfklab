<?php

namespace App\Services\Module1;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Profile photos (Module 1): private storage on the local disk, who may see a photo, and saving
 * a profile with or without a new photo.
 *
 * Saving is ordered so that a failure never leaves the account pointing at a missing file and
 * never loses the previous photo: the new file is stored first, the User row is updated in a
 * transaction, the new file is deleted again if that update fails, and the previous file is
 * deleted only after the update has committed. A crash between storing the file and committing
 * can still leave an unreferenced file in the user's photo folder; it is never shown.
 */
class ProfilePhotos
{
    public const DISK = 'local';

    public const RULES = ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'];

    public const MESSAGES = [
        'photo.uploaded' => 'The photo could not be uploaded. Choose an image of 2 MB or less.',
        'photo.image' => 'Choose a JPG, PNG or WebP image.',
        'photo.mimes' => 'Choose a JPG, PNG or WebP image.',
        'photo.max' => 'Choose an image of 2 MB or less.',
        'photo.dimensions' => 'Choose an image no larger than 4000 × 4000 pixels.',
    ];

    /** The owner, Lab Technical Staff and System Administrators may see a photo; nobody else. */
    public static function canView(?User $viewer, int|string|null $ownerId): bool
    {
        if (! $viewer || $ownerId === null) {
            return false;
        }

        return (string) $viewer->getKey() === (string) $ownerId
            || in_array($viewer->role, [User::ROLE_LAB_TECHNICAL_STAFF, User::ROLE_SYSTEM_ADMINISTRATOR], true);
    }

    /**
     * The authorised photo URL for a person shown in the interface, or null when initials should
     * show instead: no photo, a removed (soft-deleted) account, or a viewer who may not see it.
     * Accepts a User or a query row with user_id, profile_image and (optionally) deleted_at.
     */
    public static function url(?object $person, ?User $viewer = null): ?string
    {
        $viewer ??= auth()->user();

        if (! $person || blank($person->profile_image ?? null) || filled($person->deleted_at ?? null)) {
            return null;
        }

        if (! self::canView($viewer, $person->user_id ?? null) || ! Route::has('m1.users.photo')) {
            return null;
        }

        return route('m1.users.photo', $person->user_id);
    }

    /**
     * Saves validated profile attributes and, when given, a new photo, as one change: either all
     * of it is saved or none of it is.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function save(User $user, array $attributes, ?UploadedFile $photo = null): void
    {
        $previous = $user->profile_image;
        $stored = $photo ? $this->store($user, $photo) : null;

        try {
            DB::transaction(function () use ($user, $attributes, $stored): void {
                $user->fill($attributes);

                if ($stored) {
                    $user->forceFill(['profile_image' => $stored]);
                }

                if (! $user->save()) {
                    throw new RuntimeException('The profile update was cancelled before it was saved.');
                }
            });
        } catch (Throwable $exception) {
            if ($stored) {
                Storage::disk(self::DISK)->delete($stored);
            }
            // Forget the unsaved values without another query, since the database may be what failed.
            $user->setRawAttributes($user->getRawOriginal(), true);

            throw $exception;
        }

        if ($stored && $previous && $previous !== $stored) {
            Storage::disk(self::DISK)->delete($previous);
        }
    }

    /** Removes the photo: the account stops pointing at the file first, then the file is deleted. */
    public function remove(User $user): void
    {
        $previous = $user->profile_image;

        if (! $previous) {
            return;
        }

        try {
            if (! $user->forceFill(['profile_image' => null])->save()) {
                throw new RuntimeException('The photo removal was cancelled before it was saved.');
            }
        } catch (Throwable $exception) {
            $user->setRawAttributes($user->getRawOriginal(), true);

            throw $exception;
        }

        Storage::disk(self::DISK)->delete($previous);
    }

    /** Stores the upload privately under the owner's folder with a random file name. */
    protected function store(User $user, UploadedFile $photo): string
    {
        $path = $photo->store('profile-images/'.$user->getKey(), self::DISK);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The profile photo could not be written to storage.');
        }

        return $path;
    }
}
