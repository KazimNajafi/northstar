<?php
declare(strict_types=1);

/**
 * Shared database query helpers for rooms, bookings, and availability.
 */

function fetch_all_rooms(PDO $pdo, string $categorySlug = '', bool $onlyAvailable = false): array
{
    $sql = 'SELECT r.*, c.name AS category_name, c.slug AS category_slug
            FROM rooms r
            JOIN room_categories c ON c.id = r.category_id';
    $conditions = [];
    $params = [];

    if ($categorySlug !== '' && in_array($categorySlug, ['single', 'double', 'deluxe'], true)) {
        $conditions[] = 'c.slug = :slug';
        $params['slug'] = $categorySlug;
    }

    if ($onlyAvailable) {
        $conditions[] = 'r.is_available = 1';
    }

    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY r.is_featured DESC, r.room_number ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function fetch_featured_rooms(PDO $pdo, int $limit = 2): array
{
    $stmt = $pdo->prepare(
        'SELECT r.*, c.name AS category_name, c.slug AS category_slug
         FROM rooms r
         JOIN room_categories c ON c.id = r.category_id
         WHERE r.is_featured = 1
         ORDER BY r.room_number ASC
         LIMIT :lim'
    );
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    if ($rows === []) {
        $fallback = $pdo->prepare(
            'SELECT r.*, c.name AS category_name, c.slug AS category_slug
             FROM rooms r
             JOIN room_categories c ON c.id = r.category_id
             ORDER BY r.id ASC
             LIMIT :lim'
        );
        $fallback->bindValue(':lim', $limit, PDO::PARAM_INT);
        $fallback->execute();
        return $fallback->fetchAll();
    }

    return $rows;
}

function fetch_room_by_id(PDO $pdo, int $roomId): ?array
{
    if ($roomId <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT r.*, c.name AS category_name, c.slug AS category_slug
         FROM rooms r
         JOIN room_categories c ON c.id = r.category_id
         WHERE r.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $roomId]);
    $room = $stmt->fetch();

    return $room === false ? null : $room;
}

/**
 * Check whether a room is free for [checkIn, checkOut).
 * Cancelled bookings and expired pending bookings (> 24h) do not block dates.
 */
function is_room_available_for_dates(PDO $pdo, int $roomId, string $checkIn, string $checkOut, ?int $excludeBookingId = null): bool
{
    $sql = "SELECT COUNT(*) FROM bookings
            WHERE room_id = :room_id
              AND status != 'cancelled'
              AND NOT (status = 'pending' AND expires_at IS NOT NULL AND expires_at < NOW())
              AND check_in_date < :check_out
              AND check_out_date > :check_in";

    $params = [
        'room_id' => $roomId,
        'check_in' => $checkIn,
        'check_out' => $checkOut,
    ];

    if ($excludeBookingId !== null) {
        $sql .= ' AND id != :exclude_id';
        $params['exclude_id'] = $excludeBookingId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() === 0;
}
