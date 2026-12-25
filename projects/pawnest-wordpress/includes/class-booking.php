<?php
/**
 * Vet appointment booking: availability, validation, creation, cancellation.
 *
 * The demo greys out booked slots client-side; this class is the server-side
 * source of truth that re-validates every request, so two customers can
 * never book the same vet at the same time.
 *
 * @package PawNest
 */

declare(strict_types=1);

namespace PawNest;

defined('ABSPATH') || exit;

final class Booking
{
    /** Clinic opening slots (24h), matching the demo's slot picker. */
    public const SLOTS = ['09:00', '10:00', '11:00', '12:30', '14:00', '15:30', '17:00', '18:30'];

    /** Bookable services and prices (USD), shown in the booking form. */
    public const SERVICES = [
        'general-checkup'   => ['label' => 'General checkup',          'price' => 30.00],
        'vaccination'       => ['label' => 'Vaccination',              'price' => 25.00],
        'dental-cleaning'   => ['label' => 'Dental cleaning',          'price' => 60.00],
        'skin-allergy'      => ['label' => 'Skin & allergy consult',   'price' => 40.00],
        'senior-screening'  => ['label' => 'Senior pet screening',     'price' => 55.00],
    ];

    /** Veterinarians on the PawNest roster. */
    public const VETS = [
        'ayesha-khan'  => 'Dr. Ayesha Khan — Dogs & Cats',
        'omar-farooq'  => 'Dr. Omar Farooq — Surgery',
        'priya-nair'   => 'Dr. Priya Nair — Exotics & Birds',
        'daniel-lee'   => 'Dr. Daniel Lee — Dental',
    ];

    /**
     * Slots still free for a vet on a date.
     *
     * @return string[] List of "HH:MM" slot strings.
     */
    public static function available_slots(string $vet_id, string $date): array
    {
        $booked = self::booked_slots($vet_id, $date);

        return array_values(array_diff(self::SLOTS, $booked));
    }

    /**
     * Slots already taken by confirmed appointments for a vet on a date.
     *
     * @return string[]
     */
    private static function booked_slots(string $vet_id, string $date): array
    {
        $appointments = get_posts([
            'post_type'      => 'pawnest_appointment',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => [
                ['key' => '_vet_id', 'value' => $vet_id],
                ['key' => '_date', 'value' => $date],
                ['key' => '_status', 'value' => 'confirmed'],
            ],
        ]);

        return array_map(
            static fn (int $id): string => (string) get_post_meta($id, '_slot', true),
            $appointments
        );
    }

    /**
     * Validate a booking request. Returns a list of field => message
     * errors (empty when valid), mirroring the demo's inline form errors.
     *
     * @param array{name?:string,pet?:string,vet?:string,service?:string,date?:string,slot?:string} $input
     * @return array<string,string>
     */
    public static function validate(array $input): array
    {
        $errors = [];

        if (mb_strlen(trim($input['name'] ?? '')) < 2) {
            $errors['name'] = 'Please enter your name.';
        }
        if (trim($input['pet'] ?? '') === '') {
            $errors['pet'] = "Please enter your pet's name.";
        }
        if (! isset(self::VETS[$input['vet'] ?? ''])) {
            $errors['vet'] = 'Please choose a veterinarian.';
        }
        if (! isset(self::SERVICES[$input['service'] ?? ''])) {
            $errors['service'] = 'Please choose a service.';
        }

        $date  = $input['date'] ?? '';
        $today = new \DateTimeImmutable('today', wp_timezone());
        $when  = \DateTimeImmutable::createFromFormat('Y-m-d', $date, wp_timezone());

        if ($when === false || $when < $today) {
            $errors['date'] = 'Please choose today or a future date.';
        }

        $slot = $input['slot'] ?? '';
        if (! in_array($slot, self::SLOTS, true)) {
            $errors['slot'] = 'Please pick a time slot.';
        } elseif (! $errors && in_array($slot, self::booked_slots($input['vet'], $date), true)) {
            // Re-checked at save time: the slot may have been taken after
            // the customer loaded the picker.
            $errors['slot'] = 'That slot was just booked — please pick another.';
        }

        return $errors;
    }

    /**
     * Create a confirmed appointment for a customer.
     *
     * @param array{name:string,pet:string,vet:string,service:string,date:string,slot:string,notes?:string} $input
     * @return int|\WP_Error Appointment post ID, or WP_Error with field errors.
     */
    public static function book(int $owner_id, array $input): int|\WP_Error
    {
        $errors = self::validate($input);
        if ($errors) {
            return new \WP_Error('pawnest_booking_invalid', 'Booking validation failed.', [
                'status' => 422,
                'fields' => $errors,
            ]);
        }

        $service = self::SERVICES[$input['service']];

        $id = wp_insert_post([
            'post_type'   => 'pawnest_appointment',
            'post_status' => 'publish', // CPT is private; visibility via _owner_id checks.
            'post_author' => $owner_id,
            'post_title'  => sprintf(
                '%s — %s on %s at %s',
                sanitize_text_field($input['pet']),
                $service['label'],
                $input['date'],
                $input['slot']
            ),
            'meta_input'  => [
                '_owner_id' => $owner_id,
                '_name'     => sanitize_text_field($input['name']),
                '_pet'      => sanitize_text_field($input['pet']),
                '_vet_id'   => $input['vet'],
                '_service'  => $input['service'],
                '_price'    => $service['price'],
                '_date'     => $input['date'],
                '_slot'     => $input['slot'],
                '_notes'    => sanitize_textarea_field($input['notes'] ?? ''),
                '_status'   => 'confirmed',
            ],
        ], true);

        if ($id instanceof \WP_Error) {
            return $id;
        }

        self::send_confirmation($owner_id, $id);

        return $id;
    }

    /**
     * Cancel an appointment the customer owns. Cancelling frees the slot,
     * exactly as in the demo's "My appointments" list. Appointments cannot
     * be cancelled within 3 hours of the slot (clinic policy, see FAQ).
     */
    public static function cancel(int $owner_id, int $appointment_id): bool|\WP_Error
    {
        $post = get_post($appointment_id);
        if (! $post || $post->post_type !== 'pawnest_appointment'
            || (int) get_post_meta($appointment_id, '_owner_id', true) !== $owner_id) {
            return new \WP_Error('pawnest_not_found', 'Appointment not found.', ['status' => 404]);
        }

        $starts = new \DateTimeImmutable(
            get_post_meta($appointment_id, '_date', true) . ' ' . get_post_meta($appointment_id, '_slot', true),
            wp_timezone()
        );
        if ($starts < new \DateTimeImmutable('+3 hours', wp_timezone())) {
            return new \WP_Error(
                'pawnest_too_late',
                'Appointments can be cancelled up to 3 hours before the slot.',
                ['status' => 409]
            );
        }

        update_post_meta($appointment_id, '_status', 'cancelled');

        return true;
    }

    /**
     * Upcoming confirmed appointments for a customer, soonest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function upcoming_for(int $owner_id): array
    {
        $today = (new \DateTimeImmutable('today', wp_timezone()))->format('Y-m-d');

        $posts = get_posts([
            'post_type'      => 'pawnest_appointment',
            'posts_per_page' => 50,
            'meta_query'     => [
                ['key' => '_owner_id', 'value' => $owner_id],
                ['key' => '_status', 'value' => 'confirmed'],
                ['key' => '_date', 'value' => $today, 'compare' => '>=', 'type' => 'DATE'],
            ],
            'meta_key'       => '_date',
            'orderby'        => 'meta_value',
            'order'          => 'ASC',
        ]);

        return array_map(static fn (\WP_Post $p): array => [
            'id'      => $p->ID,
            'pet'     => get_post_meta($p->ID, '_pet', true),
            'vet'     => self::VETS[get_post_meta($p->ID, '_vet_id', true)] ?? '',
            'service' => self::SERVICES[get_post_meta($p->ID, '_service', true)]['label'] ?? '',
            'date'    => get_post_meta($p->ID, '_date', true),
            'slot'    => get_post_meta($p->ID, '_slot', true),
            'status'  => 'confirmed',
        ], $posts);
    }

    private static function send_confirmation(int $owner_id, int $appointment_id): void
    {
        $owner = get_userdata($owner_id);
        if (! $owner) {
            return;
        }

        wp_mail(
            $owner->user_email,
            'Your PawNest vet appointment is confirmed 🐾',
            sprintf(
                "Hi %s,\n\n%s is booked for %s with %s on %s at %s.\n"
                . "Please arrive 10 minutes early and bring any vaccination records.\n\n— The PawNest team",
                $owner->display_name,
                get_post_meta($appointment_id, '_pet', true),
                self::SERVICES[get_post_meta($appointment_id, '_service', true)]['label'],
                self::VETS[get_post_meta($appointment_id, '_vet_id', true)],
                get_post_meta($appointment_id, '_date', true),
                get_post_meta($appointment_id, '_slot', true)
            )
        );
    }
}
