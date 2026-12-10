<?php
/**
 * Stub for IDE / static-analysis tools only (e.g. Intelephense) — never
 * included at runtime and never packaged (this directory sits outside
 * serweb-frmwrk/serweb-frmwrk/, which is all the Makefile deploys).
 *
 * functions/smarty_serweb.php resolves "Smarty_Serweb_Base_Smarty" to
 * either the global Smarty class (Smarty 4.x) or \Smarty\Smarty (Smarty
 * 5.x) via class_alias(), which static analyzers cannot follow.
 *
 * This file tells them what that alias extends regardless of which major
 * version happens to be installed: when Smarty 5.x is installed, the real
 * \Smarty\Smarty already exists and the block below is a no-op; when
 * Smarty 4.x is installed, \Smarty\Smarty doesn't exist at all, so it's
 * declared here too, as a subclass of the (then real) global Smarty.
 * Either way Smarty_Serweb_Base_Smarty ends up resolvable to something
 * extending the actually-installed Smarty class.
 *
 * It also declares the Smarty-4-only bits smarty_serweb.php still uses
 * behind a "!class_exists('\Smarty\Smarty')" runtime guard
 * ($plugins_dir, SMARTY_PLUGINS_DIR), which don't exist on Smarty 5 and
 * would otherwise show up as undefined too.
 */

namespace Smarty {
    if (!class_exists(__NAMESPACE__ . '\\Smarty', false)) {
        class Smarty extends \Smarty {}
    }
}

namespace {
    if (!defined('SMARTY_PLUGINS_DIR')) {
        define('SMARTY_PLUGINS_DIR', '');
    }

    if (!class_exists('Smarty_Serweb_Base_Smarty', false)) {
        class Smarty_Serweb_Base_Smarty extends \Smarty\Smarty {
            /** @var array Smarty 4.x only; unused on Smarty 5.x */
            public $plugins_dir = [];
        }
    }
}
