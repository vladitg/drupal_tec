<?php
/**
 * @file
 * Proyecto: Custom Modules
 * Autor: Vladimir Tagle González
 * Contacto: vladitg@gmail.com
 * Creado el: 24/09/2025 09:15 AM
 * Copyright © 2025 Vladimir Tagle González. Todos los derechos reservados.
 */

<?php
namespace Drupal\user_custom\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;

class UserForm extends FormBase {
  public function getFormId() {
    return 'user_custom_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $uid = $this->getRequest()->query->get('uid');
    $user = $uid ? User::load($uid) : NULL;

    // Título dinámico
    $form['#title'] = $user ? 'Editar Usuario' : 'Crear Usuario';

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => 'Nombre de usuario',
      '#default_value' => $user ? $user->getAccountName() : '',
      '#required' => TRUE,
    ];

    $form['mail'] = [
      '#type' => 'email',
      '#title' => 'Correo electrónico',
      '#default_value' => $user ? $user->getEmail() : '',
      '#required' => TRUE,
    ];

    $form['field_phone'] = [
      '#type' => 'textfield',
      '#title' => 'Teléfono',
      '#default_value' => $user ? $user->get('field_phone')->first()?->value ?? '' : '',
    ];

    $form['pass'] = [
      '#type' => 'password',
      '#title' => 'Contraseña',
      '#required' => !$user,
      '#description' => $user ? 'Dejar vacío si no se desea cambiar la contraseña.' : '',
    ];

    // Roles
    $all_roles = user_role_names();
    unset($all_roles['anonymous']);
    $roles_default = [];

    if (!$user) {
      $roles_default['authenticated'] = TRUE;
    }

    if ($user) {
      foreach ($user->getRoles() as $role) {
        if ($role !== 'anonymous') {
          $roles_default[$role] = TRUE;
        }
      }
    }

    $form['roles'] = [
      '#type' => 'checkboxes',
      '#title' => 'Roles',
      '#options' => $all_roles,
      '#default_value' => array_keys(array_filter($roles_default, fn($v) => $v === TRUE)),
    ];

    if (isset($all_roles['authenticated'])) {
      $form['roles']['authenticated']['#disabled'] = TRUE;
    }

    // Estado
    $form['status'] = [
      '#type' => 'radios',
      '#title' => 'Estado',
      '#options' => [
        1 => 'Activo',
        0 => 'Bloqueado',
      ],
      '#default_value' => $user ? (int)$user->isActive() : 1,
    ];

    if ($user) {
      $form['uid'] = [
        '#type' => 'hidden',
        '#value' => $uid,
      ];
    }

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $user ? 'Actualizar usuario' : 'Crear usuario',
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $user = isset($values['uid']) ? User::load($values['uid']) : User::create();

    $user->setUsername($values['name']);
    $user->setEmail($values['mail']);
    if (!empty($values['pass'])) {
      $user->setPassword($values['pass']);
    }

    // Roles
    foreach ($user->getRoles() as $role) {
      if ($role !== 'authenticated') {
        $user->removeRole($role);
      }
    }

    $roles_to_assign = $values['roles'] ?? [];
    foreach ($roles_to_assign as $role) {
      if ($role && $role !== 'anonymous' && $role !== 'authenticated') {
        $user->addRole($role);
      }
    }

    // Estado
    if ($values['status'] == 1) {
      $user->activate();
    } else {
      $user->block();
    }

    $user->set('field_phone', $values['field_phone']);

    // Guardar sin disparar correo
    \Drupal::state()->set('user_mail_system_disabled', TRUE);
    $user->save();
    \Drupal::state()->delete('user_mail_system_disabled');

    $this->messenger()->addMessage('Usuario guardado correctamente.');
    $form_state->setRedirect('user_custom.list');
  }
}