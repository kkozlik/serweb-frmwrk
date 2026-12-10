<?php
/**
 * Smarty plugin
 * @package Smarty
 * @subpackage customized_plugins
 */

/**
 * Smarty date_format modifier plugin
 *
 * Type:     modifier<br>
 * Name:     my_date_format<br>
 * Purpose:  format datestamps via date<br>
 * Input:<br>
 *         - string: input date string
 *         - format: strftime format for output
 *         - default_date: default date if $string is empty
 * @author   Karel Kozlik <kozlik@kufr.cz>
 * @version 1.0
 * @param string
 * @param string
 * @param string
 * @return string|void
 */
function smarty_modifier_my_date_format($string, $format="%b %e, %Y", $default_date=null)
{
    if($string != '') {
        return date($format, _serweb_my_date_format_make_timestamp($string));
    } elseif (isset($default_date) && $default_date != '') {
        return date($format, _serweb_my_date_format_make_timestamp($default_date));
    } else {
        return;
    }
}

/**
 * Turns a DateTime object, timestamp or date string into a timestamp.
 *
 * Local copy of Smarty's own shared.make_timestamp.php plugin: that file
 * is an internal implementation detail of the Smarty library (its path
 * depends on the installed Smarty version, and Smarty 5 dropped the
 * SMARTY_PLUGINS_DIR constant needed to locate it), so this modifier
 * no longer reaches into it.
 *
 * @param DateTime|int|string $string date object, timestamp or string that can be converted using strtotime()
 * @return int
 */
function _serweb_my_date_format_make_timestamp($string)
{
    if (empty($string)) {
        return time();
    } elseif ($string instanceof DateTime || $string instanceof DateTimeInterface) {
        return (int)$string->format('U');
    } elseif (strlen($string) === 14 && ctype_digit($string)) {
        // mysql timestamp format of YYYYMMDDHHMMSS
        return mktime(
            substr($string, 8, 2),
            substr($string, 10, 2),
            substr($string, 12, 2),
            substr($string, 4, 2),
            substr($string, 6, 2),
            substr($string, 0, 4)
        );
    } elseif (is_numeric($string)) {
        return (int)$string;
    } else {
        $time = strtotime($string);
        return ($time === false) ? time() : $time;
    }
}

/* vim: set expandtab: */

?>
