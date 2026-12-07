<?php
/*
 * File:        identify_config.php
 * Author:      VWZ
 * Description: Settings for identify_wuzhen.php (Identify by Photo).
 *              Put the free Pl@ntNet API key from https://my.plantnet.org/
 *              between the quotes below. The key is shipped with the website
 *              so the module works straight after download (internet needed).
 */

define("PLANTNET_API_KEY", "2b10S8yhuYpqpnRfJ3va2WCQu");

/* Pl@ntNet identification endpoint ("all" = the worldwide flora) */
define("PLANTNET_ENDPOINT", "https://my-api.plantnet.org/v2/identify/all");
