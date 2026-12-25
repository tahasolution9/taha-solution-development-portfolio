<?php
/**
 * REST API (namespace pawnest/v1) used by the theme's booking/account
 * screens — and ready for a future mobile app. Every route requires a
 * logged-in customer and only ever touches that customer's own records.
 *
 * Routes:
 *   GET    /pawnest/v1/slots?vet=&date=        available vet time slots
 *   POST   /pawnest/v1/appointments            book an appointment
 *   GET    /pawnest/v1/appointments            my upcoming appointments
 *   DELETE /pawnest/v1/appointments/{id}       cancel an appointment
 *   GET    /pawnest/v1/pets                    my pet profiles
 *   POST   /pawnest/v1/pets                    add a pet profile
 *   DELETE /pawnest/v1/pets/{id}               delete a pet profile
 *   GET    /pawnest/v1/loyalty                 PawPoints balance, tier, progress
 *
 * @package PawNest
 */

declare(strict_types=1);

namespace PawNest;

defined('ABSPATH') || exit;

final class Rest_Api
{
    private const NAMESPACE = 'pawnest/v1';

    public static function register_routes(): void
    {
        $auth = static fn (): bool => is_user_logged_in();

        register_rest_route(self::NAMESPACE, '/slots', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'slots'],
            'permission_callback' => $auth,
            'args'                => [
                'vet'  => ['required' => true, 'sanitize_callback' => 'sanitize_key'],
                'date' => ['required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/appointments', [
            [
                'methods'             => 'GET',
                'callback'            => [self::class, 'list_appointments'],
                'permission_callback' => $auth,
            ],
            [
                'methods'             => 'POST',
                'callback'            => [self::class, 'create_appointment'],
                'permission_callback' => $auth,
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/appointments/(?P<id>\d+)', [
            'methods'             => 'DELETE',
            'callback'            => [self::class, 'cancel_appointment'],
            'permission_callback' => $auth,
        ]);

        register_rest_route(self::NAMESPACE, '/pets', [
            [
                'methods'             => 'GET',
                'callback'            => [self::class, 'list_pets'],
                'permission_callback' => $auth,
            ],
            [
                'methods'             => 'POST',
                'callback'            => [self::class, 'create_pet'],
                'permission_callback' => $auth,
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/pets/(?P<id>\d+)', [
            'methods'             => 'DELETE',
            'callback'            => [self::class, 'delete_pet'],
            'permission_callback' => $auth,
        ]);

        register_rest_route(self::NAMESPACE, '/loyalty', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'loyalty'],
            'permission_callback' => $auth,
        ]);
    }

    /** Available slots for the booking form's slot picker. */
    public static function slots(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $vet  = $request->get_param('vet');
        $date = $request->get_param('date');

        if (! isset(Booking::VETS[$vet])) {
            return new \WP_Error('pawnest_bad_vet', 'Unknown veterinarian.', ['status' => 422]);
        }
        if (\DateTimeImmutable::createFromFormat('Y-m-d', $date) === false) {
            return new \WP_Error('pawnest_bad_date', 'Date must be YYYY-MM-DD.', ['status' => 422]);
        }

        return new \WP_REST_Response([
            'vet'       => $vet,
            'date'      => $date,
            'slots'     => Booking::SLOTS,
            'available' => Booking::available_slots($vet, $date),
        ]);
    }

    public static function list_appointments(): \WP_REST_Response
    {
        return new \WP_REST_Response(Booking::upcoming_for(get_current_user_id()));
    }

    public static function create_appointment(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $result = Booking::book(get_current_user_id(), [
            'name'    => (string) $request->get_param('name'),
            'pet'     => (string) $request->get_param('pet'),
            'vet'     => sanitize_key((string) $request->get_param('vet')),
            'service' => sanitize_key((string) $request->get_param('service')),
            'date'    => sanitize_text_field((string) $request->get_param('date')),
            'slot'    => sanitize_text_field((string) $request->get_param('slot')),
            'notes'   => (string) $request->get_param('notes'),
        ]);

        if ($result instanceof \WP_Error) {
            return $result; // Carries per-field errors for the form to display.
        }

        return new \WP_REST_Response(['id' => $result, 'status' => 'confirmed'], 201);
    }

    public static function cancel_appointment(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $result = Booking::cancel(get_current_user_id(), (int) $request->get_param('id'));

        return $result instanceof \WP_Error
            ? $result
            : new \WP_REST_Response(['status' => 'cancelled']);
    }

    public static function list_pets(): \WP_REST_Response
    {
        $pets = get_posts([
            'post_type'      => 'pawnest_pet',
            'posts_per_page' => 50,
            'meta_key'       => '_owner_id',
            'meta_value'     => get_current_user_id(),
        ]);

        return new \WP_REST_Response(array_map(static fn (\WP_Post $p): array => [
            'id'      => $p->ID,
            'name'    => $p->post_title,
            'species' => get_post_meta($p->ID, '_species', true),
            'age'     => (float) get_post_meta($p->ID, '_age_years', true),
            'weight'  => (float) get_post_meta($p->ID, '_weight_kg', true),
        ], $pets));
    }

    /**
     * Add a pet profile. Validation ranges match the demo form exactly:
     * age 0–40 years, weight 0.1–120 kg.
     */
    public static function create_pet(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $name    = sanitize_text_field((string) $request->get_param('name'));
        $species = sanitize_text_field((string) $request->get_param('species'));
        $age     = (float) $request->get_param('age');
        $weight  = (float) $request->get_param('weight');

        $errors = [];
        if ($name === '') {
            $errors['name'] = "Please enter your pet's name.";
        }
        if (! in_array($species, ['Dog', 'Cat', 'Rabbit', 'Bird', 'Fish', 'Other'], true)) {
            $errors['species'] = 'Please choose a species.';
        }
        if ($age < 0 || $age > 40) {
            $errors['age'] = 'Enter an age between 0 and 40.';
        }
        if ($weight <= 0 || $weight > 120) {
            $errors['weight'] = 'Enter a weight between 0.1 and 120 kg.';
        }
        if ($errors) {
            return new \WP_Error('pawnest_pet_invalid', 'Pet validation failed.', [
                'status' => 422,
                'fields' => $errors,
            ]);
        }

        $id = wp_insert_post([
            'post_type'   => 'pawnest_pet',
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
            'post_title'  => $name,
            'meta_input'  => [
                '_owner_id'  => get_current_user_id(),
                '_species'   => $species,
                '_age_years' => $age,
                '_weight_kg' => $weight,
            ],
        ], true);

        return $id instanceof \WP_Error
            ? $id
            : new \WP_REST_Response(['id' => $id], 201);
    }

    public static function delete_pet(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $id   = (int) $request->get_param('id');
        $post = get_post($id);

        if (! $post || $post->post_type !== 'pawnest_pet'
            || (int) get_post_meta($id, '_owner_id', true) !== get_current_user_id()) {
            return new \WP_Error('pawnest_not_found', 'Pet profile not found.', ['status' => 404]);
        }

        wp_delete_post($id, true);

        return new \WP_REST_Response(['status' => 'deleted']);
    }

    public static function loyalty(): \WP_REST_Response
    {
        $user_id = get_current_user_id();

        return new \WP_REST_Response([
            'points'        => Loyalty::balance($user_id),
            'tier'          => Loyalty::tier($user_id),
            'tier_progress' => Loyalty::tier_progress($user_id),
            'redeem_block'  => Rules::POINTS_REDEEM_BLOCK,
            'redeem_value'  => Rules::POINTS_REDEEM_VALUE,
            'can_redeem'    => Loyalty::balance($user_id) >= Rules::POINTS_REDEEM_BLOCK,
        ]);
    }
}
