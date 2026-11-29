<?php

namespace App\Album;

/** Every "who may do what" rule in one place. */
final class Permissions
{
    public static function isOwner(?array $user): bool
    {
        return ($user['role'] ?? null) === 'owner';
    }

    public static function canDeletePhoto(array $user, array $photo): bool
    {
        return self::isOwner($user) || ($photo['uploaded_by'] ?? null) === $user['id'];
    }

    public static function canDeleteAlbum(array $user, array $album): bool
    {
        return self::isOwner($user) || ($album['created_by'] ?? null) === $user['id'];
    }

    public static function canEditLetter(array $user, array $letter): bool
    {
        return ($letter['from'] ?? null) === $user['id'];
    }

    public static function canOpenLetter(array $user, array $letter): bool
    {
        return ($letter['to'] ?? null) === $user['id'];
    }

    public static function canDeleteCoupon(array $user, array $coupon): bool
    {
        return ($coupon['from'] ?? null) === $user['id'] && empty($coupon['redeemed_at']);
    }

    public static function canUseCoupon(array $user, array $coupon): bool
    {
        return ($coupon['to'] ?? null) === $user['id'];
    }

    public static function canDeleteBucketItem(array $user, array $item): bool
    {
        return self::isOwner($user) || ($item['added_by'] ?? null) === $user['id'];
    }

    public static function canEditQuizQuestion(array $user, array $question): bool
    {
        return ($question['about'] ?? null) === $user['id'];
    }

    public static function canAnswerQuizQuestion(array $user, array $question): bool
    {
        return ($question['about'] ?? null) !== $user['id'];
    }

    public static function canDeleteDailyQuestion(array $user, array $question): bool
    {
        return self::isOwner($user) || ($question['by'] ?? null) === $user['id'];
    }
}
