<?php
/**
 * Smarty template engine customized for serweb
 *
 * @author     Karel Kozlik
 * @package    serweb
 * @subpackage framework
 */

/**
 *  Smarty 4.x (global Smarty class) and Smarty 5.x (namespaced \Smarty\Smarty)
 *  are both supported; resolve whichever is installed to a common alias.
 *  See ../../.ide-stubs/smarty_serweb_base_smarty.stub.php for an IDE-only
 *  stub that lets static analysis tools (e.g. Intelephense) resolve this
 *  alias, which they cannot follow at runtime.
 */
if (!class_exists('Smarty_Serweb_Base_Smarty', false)) {
    class_alias(class_exists('\Smarty\Smarty') ? '\Smarty\Smarty' : 'Smarty', 'Smarty_Serweb_Base_Smarty');
}

/**
 * Smarty template engine customized for serweb
 *
 * Works with both Smarty 4.x and Smarty 5.x (see composer.json); which one
 * is actually installed is decided by composer.lock, not by this class.
 * See INSTALL.txt ("Smarty template engine" section) for what applications
 * built on top of the framework need to set up or be aware of.
 *
 * @package    serweb
 * @subpackage framework
 */
class Smarty_Serweb extends Smarty_Serweb_Base_Smarty {

    public function __construct() {
        global $config, $_SERWEB;

        // Smarty does not support "magic_quotes_runtime" enabled
        // So make sure to disable it.
        ini_set("magic_quotes_runtime", 0);

        // Class Constructor. These automatically get set with each new instance.
        parent::__construct();

        //set smarty directories
        $template_dir = array($_SERWEB["templatesdir"]);
        if ($_SERWEB["templatesdir"] != $_SERWEB["coretemplatesdir"]){
            $template_dir[] = $_SERWEB["coretemplatesdir"];
        }
        $this->setTemplateDir($template_dir);
        $this->setConfigDir($_SERWEB["templatesdir"].'configs/');

        if (!empty($config->smarty_compile_dir)){
            RecursiveMkdir($config->smarty_compile_dir);
            $this->setCompileDir($config->smarty_compile_dir);
        }
        else{
            $this->setCompileDir($_SERWEB["templatesdir"].'templates_c/');
        }

        // Smarty 5 no longer resolves its own bundled plugins (modifiers,
        // functions, ...) via plugins_dir, only Smarty 4 still needs this.
        if (!class_exists('\Smarty\Smarty')) {
            $this->plugins_dir = array(SMARTY_PLUGINS_DIR);
        }

        // custom plugins are registered explicitly below instead of relying
        // on directory scanning, which Smarty 5 dropped
        $this->_registerPluginsFromDir($_SERWEB["corefunctionsdir"]."smarty_plugins/");
        if (!empty($_SERWEB["smartypluginsdir"])){
            $this->_registerPluginsFromDir($_SERWEB["smartypluginsdir"]);
        }

        // native PHP functions used directly as modifiers in templates
        // (e.g. {$var|json_encode}) have to be registered explicitly too
        if (!empty($_SERWEB["smarty_native_modifiers"])){
            foreach ($_SERWEB["smarty_native_modifiers"] as $function_name){
                $this->registerPlugin('modifier', $function_name, $function_name);
            }
        }

        // fallback for any native PHP function used as a modifier without
        // being explicitly registered above; Smarty 4 already allows this
        // natively (with a deprecation notice), Smarty 5 needs the
        // extension mechanism to restore the same behavior
        if (class_exists('\Smarty\Extension\Base')) {
            $this->addExtension(new class extends \Smarty\Extension\Base {
                public function getModifierCallback(string $modifierName) {
                    return is_callable($modifierName) ? $modifierName : null;
                }
            });
        }
    }

    /**
     *  Register all plugins found in a directory, replacing Smarty's own
     *  (Smarty 5 dropped) directory-scanning plugin discovery.
     *
     *  Plugin files must follow Smarty's naming convention:
     *  "<type>.<name>.php" defining a "smarty_<type>_<name>" function,
     *  e.g. "modifier.my_date_format.php" / "smarty_modifier_my_date_format".
     *
     *  @param string $dir directory to scan for plugin files
     */
    private function _registerPluginsFromDir($dir){
        foreach (glob(rtrim($dir, '/\\').'/*.php') as $file){
            if (!preg_match('/^(function|modifier)\.([a-zA-Z0-9_]+)\.php$/', basename($file), $matches)){
                continue;
            }
            list(, $type, $name) = $matches;

            if (isset($this->registered_plugins[$type][$name])){
                continue;
            }

            require_once($file);
            $this->registerPlugin($type, $name, "smarty_{$type}_{$name}");
        }
    }


    /**
     *  Assign OOH form to smarty variable
     *
     *  @param  string  $form_name      name of smarty variable
     *  @param  object  $form           OOH Form
     *  @param  array   $start_arg      associative array of arguments of method {@link form::start() $form->start}
     *  @param  array   $finish_arg     associative array of arguments of method {@link form::finish() $form->finish}
     */
    function assign_phplib_form($form_name, OohForm $form, $start_arg = array(), $finish_arg = array()){
        global $controler;

        $controler->trigger_event("pre_form_smarty");

        /* do not leave 'action' empty */
        if (empty($start_arg['action'])) {
            $start_arg['action'] = $controler->url($_SERVER['PHP_SELF']);
        }

        /* assign default values to args */
        if (isset($start_arg['form_name']))     $form->name($start_arg['form_name']);
        if (isset($start_arg['jvs_name']))      $form->jvs_name($start_arg['jvs_name']);
        if (isset($start_arg['method']))        $form->method($start_arg['method']);
        if (isset($start_arg['action']))        $form->action($start_arg['action']);
        if (isset($start_arg['target']))        $form->target($start_arg['target']);

        if (isset($finish_arg['before']))       $form->js_before($finish_arg['before']);
        if (isset($finish_arg['after']))        $form->js_after($finish_arg['after']);


        /* create associative array of form elements and begin and end tags of form */
        $f = array();

        /* add begin tag to assoc array */
        $f['start'] =  $form->start();
        /* add end tag to assoc array */
        $f['finish'] = $form->finish();

        /* add elements of form to assoc array */
        foreach($form->get_element_names() as $name){
            $el = $form->get_element_obj($name);

            /* if element is radio we must add form elements for each radio button */
            if ($el->get_type() == 'radio'){
                $radio_values = $el->get_radio_values();
                foreach($radio_values as $val){
                    $f[$name.'_'.$val] = $form->get_element($name, $val);
                }
            }
            else {
                /* for all others elements simply add them to $f array */
                $f[$name] = $form->get_element($name);
            }
        }

        $this->assign($form_name, $f);
        $this->assign($form_name."obj", $form);

        $controler->trigger_event("post_form_smarty");
    }
}
