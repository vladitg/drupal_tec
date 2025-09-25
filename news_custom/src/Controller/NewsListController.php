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
namespace Drupal\news_custom\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\Entity\Node;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\Core\Render\Markup;

class NewsListController extends ControllerBase {
  public function content() {
    $header = ['ID', 'Título', 'Categoría', 'Estado', 'Operaciones'];
    $rows = [];

    $query_value = \Drupal::request()->query->get('search');
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $query = $storage->getQuery()->condition('type', 'news')->accessCheck(FALSE);

    if ($query_value) {
      $group = $query->orConditionGroup()->condition('title', '%' . $query_value . '%', 'LIKE');
      $query->condition($group);
    }

    $query->pager(10);
    $nids = $query->execute();
    $nodes = Node::loadMultiple($nids);

    foreach ($nodes as $node) {
      $edit_url = Url::fromRoute('news_custom.form', ['nid' => $node->id()]);
      $edit_link = Link::fromTextAndUrl('Editar', $edit_url)->toString();
      $category = $node->get('field_categoria')->entity ? $node->get('field_categoria')->entity->label() : '';
      $rows[] = [
        $node->id(),
        $node->getTitle(),
        $category,
        $node->isPublished() ? 'Publicado' : 'Borrador',
        Markup::create($edit_link),
      ];
    }

    $add_link = Link::fromTextAndUrl('Agregar noticia', Url::fromRoute('news_custom.form'))->toRenderable();
    $add_link['#attributes'] = ['class' => ['button', 'button--primary']];

    return [
      'add_news' => $add_link,
      'table' => [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => 'No hay noticias',
        '#cache' => ['max-age' => 0],
      ],
      'pager' => ['#type' => 'pager'],
    ];
  }
}