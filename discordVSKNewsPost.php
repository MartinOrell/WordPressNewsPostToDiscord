<?php
/*
 * Plugin Name: Discord VSK News Post
 * Description: Posts news on Discord. Set discord webhook and role to get notifications at Settings->General
 * Author: Martin Orell
*/


//dvsknp is a prefix for DiscordVSKNewsPost to avoid name collisions


//Callback function for transition_post_status
//This triggers when a post is transitioned from one status to another
//new_status is the new post status
//old_status is the previous post status
//post is the post object
//post_to_discord sends a message in a discord server with a link to the new post
function dvsknp_post_to_discord($new_status, $old_status, $post){

    //Check if a new post is published
    if($new_status != 'publish' || $old_status == 'publish' || $post->post_type != 'post'){
        return;
    }

    //retrieve the discord webhook url
    if(get_option('dvsknp_discord_webhook_url') == null){
        return;
    }
    $webhookURL = get_option('dvsknp_discord_webhook_url');

    //retrieve the discord role id
    if(get_option('dvsk_discord_role_id') == null){
        return;
    }
    $roleId = get_option('dvsk_discord_role_id');

    $message = "<@&" . $roleId . "> " . $post->post_title . " " . get_permalink($post->ID);
    $postData = array('content' => $message);

    //cURL is used to transfer data with urls to discord
    $curl = curl_init($webhookURL);
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($curl, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);

    curl_exec($curl);
    $errors = curl_error($curl);

    dvsknp_log_message($errors);
}

function dvsknp_log_message($log){
    
    if(WP_DEBUG === true){
        if(is_array($log) || is_object($log)){
            error_log(print_r($log, true));
        }
        else{
            error_log($log);
        }
    }
}

//Add a hook to call dvsknp_post_to_discord whenever transition_post_status is triggered
//Use priority 10 (default)
//The callback function has 3 arguments
add_action('transition_post_status', 'dvsknp_post_to_discord', 10, 3);




//Callback function that echoes content shown
//at the top of the settings section
//before the actual fields
function dvsknp_settings_section_callback(){
    echo "<p>A valid Discord Webhook URL is required.";
}

//Callback function that echoes HTML input tags
//for the webhook setting field
function dvsknp_webhook_setting_callback(){
    echo '<input name="dvsknp_discord_webhook_url" id="dvsknp_discord_webhook_url" type="text" value="' . get_option('dvsknp_discord_webhook_url') . '">';
}

//Callback function that echoes HTML input tags
//for the role id field
function dvsknp_role_setting_callback(){
    echo '<input name="dvsk_discord_role_id" id="dvsk_discord_role_id" type="text" value="' . get_option('dvsk_discord_role_id') . '">';
}

//Callback function for admin_init
//This triggers when an admin screen is being initialized
//Makes it possible for admin to edit the discord hook and role id
function dvsknp_add_settings_field(){
    
    $page = 'general';

    $sectionId = 'dvsknp_section_id';
    $sectionTitle = 'News post to Discord';
    $sectionCallBack = 'dvsknp_settings_section_callback';

    $webhookId = 'dvsknp_discord_webhook_url';
    $webhookTitle = 'Discord Webhook URL';
    $webhookCallback = 'dvsknp_webhook_setting_callback';

    $roleId = 'dvsk_discord_role_id';
    $roleTitle = 'Discord Role Id';
    $roleCallback = 'dvsknp_role_setting_callback';

    add_settings_section($sectionId, $sectionTitle, $sectionCallBack, $page);
    add_settings_field($webhookId, $webhookTitle, $webhookCallback, $page, $sectionId);
    add_settings_field($roleId, $roleTitle, $roleCallback, $page, $sectionId);

    register_setting($page, $webhookId);
    register_setting($page, $roleId);
}

//add custom hook
//On admin-init
//call dvsknp_add_settings_field
add_action('admin_init', 'dvsknp_add_settings_field');