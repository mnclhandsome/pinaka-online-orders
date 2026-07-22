<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Pinaka_Profile_Api_Controller {

    protected $namespace = 'pinaka-pos/v1';
    protected $rest_base = 'profile';

    public function register_routes() {

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            array(
                array(
                    'methods'  => 'GET',
                    'callback' => array($this, 'get_user_profile'),
                    'permission_callback' => array($this, 'check_user_permission'),
                ),
                array(
                    'methods'  => 'POST',
                    'callback' => array($this, 'update_user_profile'),
                    'permission_callback' => array($this, 'check_user_permission'),
                ),
            )
        );
        
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/upload-image',
            array(
                array(
                    'methods'  => 'POST',
                    'callback' => array($this, 'upload_profile_image'),
                    'permission_callback' => array($this, 'check_user_permission'),
                ),
            )
        );
        
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/delete-image',
            array(
                array(
                    'methods'  => 'DELETE',
                    'callback' => array($this, 'delete_profile_image'),
                    'permission_callback' => array($this, 'check_user_permission'),
                ),
            )
        );
        
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/get-image',
            array(
                array(
                    'methods'  => 'GET',
                    'callback' => array($this, 'get_profile_image'),
                    'permission_callback' => array($this, 'check_user_permission'),
                ),
            )
        );
    }
    
    public function upload_profile_image( WP_REST_Request $request ) {

        $user_id = get_current_user_id(); // ✅ IMPORTANT
    
        if ( empty($_FILES['profile_image']['name']) ) {
            return new WP_Error('no_file', 'No file uploaded.', ['status' => 400]);
        }
    
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
    
        $attachment_id = media_handle_upload('profile_image', 0);
    
        if ( is_wp_error($attachment_id) ) {
            return new WP_Error('upload_error', $attachment_id->get_error_message(), ['status' => 500]);
        }
    
        $image_url = wp_get_attachment_url($attachment_id);
    
        update_user_meta($user_id, 'profilepicture', esc_url($image_url));
    
        return [
            'status' => true,
            'image' => $image_url
        ];
    }
    
    public function delete_profile_image( WP_REST_Request $request ) {

        $user_id = get_current_user_id();
    
        if ( ! $user_id ) {
            return new WP_Error(
                'unauthorized',
                'User not logged in',
                ['status' => 401]
            );
        }
    
        // ✅ Get image URL (same key as upload)
        $image_url = get_user_meta($user_id, 'profilepicture', true);
    
        if ( empty($image_url) ) {
            return new WP_Error(
                'no_image',
                'No profile image found',
                ['status' => 404]
            );
        }
    
        // ✅ Convert URL → attachment ID
        $attachment_id = attachment_url_to_postid($image_url);
    
        // ✅ Delete from media if exists
        if ($attachment_id) {
            wp_delete_attachment($attachment_id, true);
        }
    
        // ✅ Remove meta
        delete_user_meta($user_id, 'profilepicture');
    
        return [
            'status'  => true,
            'message' => 'Profile image deleted successfully'
        ];
    }
    
    public function get_profile_image() {

        $user_id = get_current_user_id();
    
        $image = get_user_meta($user_id, 'profilepicture', true);
    
        return [
            'status' => true,
            'image' => $image
        ];
    }

    // ================= PERMISSION =================
    public function check_user_permission() {

        if ( ! is_user_logged_in() ) {
            return new WP_Error(
                'unauthorized',
                'Unauthorized',
                array( 'status' => 401 )
            );
        }

        return true;
    }

    // ================= GET PROFILE =================
    public function get_user_profile() {

        $user_id = get_current_user_id();
        $user    = get_userdata($user_id);

        $attachment_id = get_user_meta($user_id, 'profile_image', true);

        $profile_image = $attachment_id
            ? wp_get_attachment_image_url($attachment_id, 'thumbnail')
            : '';

        return [
            'first_name' => $user->first_name,
            'lastname' => $user->last_name,
            'username' => $user->user_login,
            'email'    => $user->user_email,
            'gender'   => get_user_meta($user_id, 'gender', true),
            'phone'    => get_user_meta($user_id, 'phone', true),
            'profile_image' => $profile_image,
            'role' => !empty($user->roles) ? $user->roles[0] : ''
        ];
    }
    // ================= UPDATE PROFILE =================
    public function update_user_profile( WP_REST_Request $request ) {

    $user_id = get_current_user_id();
    $params = $request->get_params();

    if ( empty($params) && empty($_FILES) ) {
    return new WP_Error(
        'no_data',
        'No data provided.',
        array( 'status' => 400 )
    );
}

    $updated = false;

     // Update First & Last Name
    if ( isset($params['first_name']) ) {

        wp_update_user([
            'ID'         => $user_id,
            'first_name' => sanitize_text_field($params['first_name'] ?? ''),
         
        ]);

        $updated = true;
    }

    if ( isset($params['last_name']) ) {

        wp_update_user([
            'ID'         => $user_id,
            'last_name' => sanitize_text_field($params['last_name'] ?? ''),
         
        ]);

        $updated = true;
    }

    // Update email
    if ( isset($params['email']) && ! empty($params['email']) ) {
        wp_update_user([
            'ID'         => $user_id,
            'user_email' => sanitize_email($params['email'])
        ]);
        $updated = true;
    }

    // Update gender ONLY if not empty
    if ( isset($params['gender']) && $params['gender'] !== '' ) {
        update_user_meta(
            $user_id,
            'gender',
            sanitize_text_field($params['gender'])
        );
        $updated = true;
    }

    // Update phone ONLY if not empty
    if ( isset($params['phone']) && $params['phone'] !== '' ) {
        update_user_meta(
            $user_id,
            'phone',
            sanitize_text_field($params['phone'])
        );
        $updated = true;
    }
    // ================= PROFILE IMAGE =================
if ( ! empty($_FILES['profile_image']) ) {

    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/media.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');

    $attachment_id = media_handle_upload('profile_image', 0);

    if ( is_wp_error($attachment_id) ) {

        return new WP_Error(
            'upload_error',
            'Image upload failed.',
            array('status' => 500)
        );
    }

    $image_url = wp_get_attachment_url($attachment_id);

    update_user_meta(
        $user_id,
        'profile_image',
        $attachment_id
    );

    $updated = true;
}

    if ( ! $updated ) {
        return new WP_Error(
            'nothing_updated',
            'No valid fields provided.',
            array( 'status' => 400 )
        );
    }

    return [
        'status'  => true,
        'message' => 'Profile updated successfully'
    ];
}
}
add_filter('pre_get_avatar_data', function($args, $id_or_email){

    $user = false;

    if (is_numeric($id_or_email)) {
        $user = get_user_by('id', $id_or_email);
    } elseif (is_object($id_or_email) && !empty($id_or_email->user_id)) {
        $user = get_user_by('id', $id_or_email->user_id);
    } elseif (is_string($id_or_email)) {
        $user = get_user_by('email', $id_or_email);
    }

    if (!$user) return $args;

    $avatar_id = get_user_meta($user->ID, 'profile_image', true);

    if ($avatar_id) {
        $url = wp_get_attachment_image_url($avatar_id, 'thumbnail');
        if ($url) {
            $args['url'] = $url;
        }
    }

    return $args;

}, 10, 2);