<?

namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class Form {

    protected $save = false;
    protected $form = [];
    protected $template_path = '/resources/forms/';
    protected Request $request;
    protected $data = [];
    protected $fields = [];
    protected $valid = false;
    protected $validation;

    public function __construct(Request $request, $template = '', $data = []) {
        $this->request($request);
        if(!empty($template)) {
            $this->template($template);
        }

        $this->data = [];
        if(!empty($data)) {
            foreach($data as $key=>$value) {
                $this->data[$key] = $value;
            }
        }
        $this->addValues();
        $this->useRequestData();
    }

    public function request(Request $request) {
        $this->request = $request;
        return $this;
    }

    public function useRequestData() {
        $request = $this->request;

        // Check for flags
        if(isset($request->save)) {
            if($request->save === "true" || $request->save === true) {
                $this->save = true;
            }
        }

        if(!empty($request) && !empty($request->data)) {
            foreach($request->data as $key=>$value) {
                $add_value = true;
                $form_key = array_search($key, array_column($this->form, 'name'));
                if($form_key !== false) {
                    if($this->form[$form_key]['disabled']) {
                        $add_value = false;
                    }
                }

                if($add_value) {
                    $this->data[$key] = $value;
                }
            }
        }
        $this->addValues();
        return $this;
    }

    public function addValues() {
        if(!empty($this->form)) {
            foreach($this->form as $key => &$form) {
                if(array_key_exists($form['name'], $this->data)) {
                    if(is_null($this->data[$form['name']])) {
                        $form['value'] = "";
                    } else {
                        if(array_key_exists('disabled', $form) && $form['disabled'] === false) {
                            $form['value'] = $this->data[$form['name']];
                        } else {
                            $form['value'] = $this->data[$form['name']];
                        }
                    }
                }
            }
        }
        return $this;
    }

    public function remove($key = '') {
        if (!empty($key)) {
            foreach ($this->form as $f_key => &$form) {
                if (array_key_exists('name', $form)) {
                    if ($form['name'] == $key) {
                        unset($this->form[$f_key]);
                        return $this;
                    }
                }
            }
        }
        return $this;
    }


    public function template($key) {
        list($folder, $file) = explode('.', $key, 2);

        $path = base_path($this->template_path . $folder . '/' . $file . '.php');
        if (file_exists($path)) {
            $this->form = include($path);
        }
        return $this;
    }

    // Get, update, validate
    public function get($field = '', $key = 'value') {
        foreach($this->form as $form) {
            if(array_key_exists('name', $form)) {
                if(($form['name'] == $field) && array_key_exists($key, $form)) {
                    return $form[$key];
                }
            }
        }
        return false;
    }

    public function change($field = '',$key = 'value', $value = '') {
        foreach($this->form as &$form) {
            if(array_key_exists('name', $form)) {
                if(($form['name'] == $field) && array_key_exists($key, $form)) {
                    $form[$key] = $value;
                    return $this;
                }
            }
        }
        return false;
    }

    public function validate($field_key = null) {
        $this->useRequestData();
        $validator_array = [];

        if(is_null($field_key)) {
            $this->valid = true;

            foreach($this->form as $key => &$err) {
                $err['errors'] = null;
            }
        }


        foreach($this->form as $key => $field) {
            $field_name = false;
            $validation_array = [];
            if(!empty($field['validation']) && is_array($field['validation'])) {

                if(array_search($field['name'], array_keys($field['validation'])) !== false) {
                    $field_name = true;
                    $validation_array = $field['validation'];

                    if($field['type'] == 'select' || $field['type'] == 'multiselect' || $field['type'] == 'selectsearch') {
                        $selection_values = [];
                        if(!empty($field['values'])) {
                            foreach($field['values'] as $val) {
                                if(is_array($val) && array_key_exists('id', $val)) {
                                    $selection_values[] = $val['id'];
                                }
                            }
                        }

                        if(!empty($selection_values)) {
                            switch($field['type']) {
                                case 'multiselect':
                                    $validation_array[$field['name'].'.*'][] = "in:".implode(',', $selection_values);
                                    break;
                                case 'select':
                                    $validation_array[$field['name']][] = "in:".implode(',', $selection_values);
                                    break;
                            }
                        } else {
                            $validation_array[$field['name'].'.*'][] = "in:null";
                        }
                    }

                    if(!empty($field['mandatory']) && $field['mandatory']) {
                        $validation_array[$field['name']] = "required";
                    }

                } else {
                    foreach($field['validation'] as $validation) {
                        $validation_array[] = $validation;
                    }
                }
            }

            if(!$field_name) {
                if(!empty($field['mandatory']) && $field['mandatory']) {
                    if(array_search('required', $validation_array) === false) {
                        $validation_array[] = "required";
                    }
                }

                if(isset($field['type']) && ($field['type'] === "select" || $field['type'] === "multiselect" || $field['type'] === "selectsearch") ) {
                    if(isset($field['values']) && !empty($field['values'])) {
                        $values = [];
                        foreach($field['values'] as $value) {
                            if(is_array($value) && array_key_exists('id', $value)) {
                                $values[] = $value['id'];
                            }
                        }

                        if(!empty($values)) {
                            $validation_array[] = "in:" . implode(',', $values);
                        }
                    } else {
                        $validation_array[] = "in:null";
                    }
                }
            }

            if(is_null($field_key)) {
                if($field_name) {
                    $validator_array = array_merge($validator_array, $validation_array);
                } else {
                    $validator_array[$field['name']] = $validation_array;
                }
            } else {
                if($field['name'] == $field_key) {
                    if($field_name) {
                        $validator_array = array_merge($validator_array, $validation_array);
                    } else {
                        $validator_array[$field['name']] = $validation_array;
                    }
                    break;
                }
            }

        }

        $data = [];

        foreach($this->form as $value) {
            if(is_null($field_key)) {
                $data[$value['name']] = $value['value'];
            } else {
                if($value['name'] == $field_key) {
                    $data[$value['name']] = $value['value'];
                    break;
                }
            }
        }

        $this->validation = Validator::make($data, $validator_array);
        $errors = $this->validation->errors();
        if(is_null($field_key)) {
            foreach($errors->getMessages() as $field => $error) {
                $field = explode('.', $field);
                $field = $field[0];
                foreach($this->form as $key => &$interface) {
                    if($interface['name'] === $field) {
                        $interface['errors'] = $error;

                        if($error !== null) {
                            $this->valid = false;
                        }

                        break;
                    }
                }
            }

            return $this;
        } else {
            return $errors->getMessages();
        }
    }

    public function isValid() {
        return $this->valid;
    }

    public function setValid($value) {
        $this->valid = $value;
        return $this;
    }

    public function save() {
        return $this->save;
    }

    public function addFields($data = [])
    {
        $this->fields = array_merge($this->fields, $data);
        return $this;
    }

    public function view()
    {
        $data = [];
        foreach($this->form as $interface) {
            unset($interface['validation']);
            unset($interface['mandatory']);
            unset($interface['disabled']);
            unset($interface['errors']);
            unset($interface['values']);
            $data[] = ['title' => ucfirst(__('validation.attributes.'.$interface['name']))] + $interface;
        }

        return array_merge($this->fields, [
            'data' => $data
        ]);
    }

    public function output() {
        $remove_keys = ['validation'];
        // Remove fields
        foreach($this->form as &$form) {
            // Add title fields
            $form = ['title' => ucfirst(__('validation.attributes.'.$form['name']))] + $form;
            foreach($remove_keys as $key) {
                unset($form[$key]);
            }
        }

        $response_form = [
            'save' => $this->save,
            'valid' => $this->valid,
            'data' => $this->form
        ];

        return array_merge($this->fields, $response_form);
    }
}
