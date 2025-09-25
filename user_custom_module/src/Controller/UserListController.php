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
namespace Drupal\user_custom\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\user\Entity\User;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;

class UserListController extends ControllerBase {
  public function content() {
    $header = ['ID', 'Nombre', 'Email', 'Teléfono', 'Roles', 'Estado', 'Operaciones'];
    $rows = [];

    $query_value = \Drupal::request()->query->get('search');
    $storage = \Drupal::entityTypeManager()->getStorage('user');
    $query = $storage->getQuery();
    $query->accessCheck(FALSE);

    if ($query_value) {
      $group = $query->orConditionGroup()
        ->condition('name', '%' . $query_value . '%', 'LIKE')
        ->condition('mail', '%' . $query_value . '%', 'LIKE')
        ->condition('field_phone', '%' . $query_value . '%', 'LIKE');
      $query->condition($group);
    }

    $query->pager(10);
    $uids = $query->execute();
    $users = User::loadMultiple($uids);

    // Excluir usuarios con rol 'anonymous' después de cargar
    $users = array_filter($users, fn($u) => !in_array('anonymous', $u->getRoles()));

    foreach ($users as $user) {
      $edit_url = Url::fromRoute('user_custom.form', ['uid' => $user->id()]);
      $edit_link = Link::fromTextAndUrl('Editar', $edit_url)->toString();
      $rows[] = [
        $user->id(),
        $user->getAccountName(),
        $user->getEmail(),
        $user->get('field_phone')->first()?->value ?? '',
        implode(', ', $user->getRoles()),
        $user->isBlocked() ? 'Bloqueado' : 'Activo',
        Markup::create($edit_link),
      ];
    }

    $search_form = [
      '#type' => 'container',
      'search' => [
        '#type' => 'textfield',
        '#title' => 'Buscar usuarios',
        '#default_value' => $query_value ?? '',
      ],
      'submit' => [
        '#type' => 'submit',
        '#value' => 'Buscar',
        '#attributes' => ['onclick' => 'this.form.method="get";'],
      ],
      '#attributes' => ['method' => 'get'],
    ];

    $add_link = Link::fromTextAndUrl('Agregar nuevo usuario', Url::fromRoute('user_custom.form'))->toRenderable();
    $add_link['#attributes'] = ['class' => ['button', 'button--primary']];

    return [
      'search_form' => $search_form,
      'add_user' => $add_link,
      'table' => [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => 'No hay usuarios',
        '#cache' => ['max-age' => 0],
      ],
      'pager' => [
        '#type' => 'pager',
      ],
    ];
  }
}