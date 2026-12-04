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

    public static function canEditCalendarEvent(array $user, array $event): bool
    {
        return self::isOwner($user) || ($event['added_by'] ?? null) === $user['id'];
    }

    /** Only the person who asked edits, deletes or reopens their request. */
    public static function canEditHelp(array $user, array $item): bool
    {
        return ($item['by'] ?? null) === $user['id'];
    }

    /** You can't help yourself: only the other person takes an open, unclaimed request. */
    public static function canTakeHelp(array $user, array $item): bool
    {
        return ($item['by'] ?? null) !== $user['id'] && empty($item['helper']) && empty($item['done_at']);
    }

    public static function canReleaseHelp(array $user, array $item): bool
    {
        return ($item['helper'] ?? null) === $user['id'] && empty($item['done_at']);
    }

    public static function canCompleteHelp(array $user, array $item): bool
    {
        return empty($item['done_at']) && in_array($user['id'], [$item['by'] ?? null, $item['helper'] ?? null], true);
    }
}
