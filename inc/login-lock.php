<?php

/**
 * Verrouillage temporaire des connexions pendant les travaux.
 *
 * Seuls les utilisateurs autorisés (par défaut l'ID 6) peuvent se connecter.
 * Les autres sont refusés à la connexion, et leurs sessions déjà ouvertes
 * (cookie, mot de passe d'application) sont ignorées.
 *
 * Pour lever le verrou : passer PSYBERRI_LOGIN_LOCK à false
 * (ex. dans wp-config-local.php) ou retirer le require dans functions.php.
 *
 * @package psyberri
 * @since 1.5.0
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!defined('PSYBERRI_LOGIN_LOCK')) {
	define('PSYBERRI_LOGIN_LOCK', true);
}

/**
 * IDs des utilisateurs autorisés à se connecter pendant le verrou.
 *
 * @since 1.5.0
 *
 * @return int[]
 */
function psyberri_login_lock_allowed_ids()
{
	$ids = apply_filters('psyberri_login_lock_allowed_ids', array(6));

	return array_map('absint', (array) $ids);
}

/**
 * Indique si un utilisateur est bloqué par le verrou.
 *
 * @since 1.5.0
 *
 * @param int $user_id ID de l'utilisateur.
 * @return bool
 */
function psyberri_login_lock_blocks($user_id)
{
	$user_id = absint($user_id);

	return PSYBERRI_LOGIN_LOCK
		&& $user_id > 0
		&& !in_array($user_id, psyberri_login_lock_allowed_ids(), true);
}

/**
 * Refuse la connexion aux utilisateurs non autorisés.
 *
 * Priorité 100 : après l'authentification par mot de passe (priorité 20).
 *
 * @since 1.5.0
 *
 * @param WP_User|WP_Error|null $user Résultat de l'authentification.
 * @return WP_User|WP_Error|null
 */
function psyberri_login_lock_authenticate($user)
{
	if ($user instanceof WP_User && psyberri_login_lock_blocks($user->ID)) {
		return new WP_Error(
			'psyberri_login_lock',
			__('Le site est en travaux : les connexions sont temporairement désactivées.', 'psyberri')
		);
	}

	return $user;
}
add_filter('authenticate', 'psyberri_login_lock_authenticate', 100);

/**
 * Ignore les sessions déjà ouvertes des utilisateurs non autorisés.
 *
 * Couvre les cookies de connexion et les mots de passe d'application (REST).
 *
 * @since 1.5.0
 *
 * @param int|false $user_id ID de l'utilisateur détecté.
 * @return int|false
 */
function psyberri_login_lock_current_user($user_id)
{
	if ($user_id && psyberri_login_lock_blocks($user_id)) {
		return false;
	}

	return $user_id;
}
add_filter('determine_current_user', 'psyberri_login_lock_current_user', 100);
