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
namespace Drupal\news_custom\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\Entity\Node;

class NewsForm extends FormBase {
  public function getFormId() {
    return 'news_custom_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $nid = $this->getRequest()->query->get('nid');
    $node = $nid ? Node::load($nid) : NULL;

    $form['#title'] = $node ? 'Editar Noticia' : 'Crear Noticia';

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => 'Título',
      '#default_value' => $node ? $node->getTitle() : '',
      '#required' => TRUE,
    ];

    // Campo body
    $form['body'] = [
      '#type' => 'text_format',
      '#title' => 'Contenido',
      '#format' => 'full_html',
      '#default_value' => ($node && $node->hasField('body')) ? $node->get('body')->value : '',
    ];

    // Campo categoría
    $options = [];
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('categorias');
    foreach ($terms as $term) {
      $options[$term->tid] = $term->name;
    }
    $form['field_categoria'] = [
      '#type' => 'select',
      '#title' => 'Categoría',
      '#options' => $options,
      '#default_value' => ($node && $node->hasField('field_categoria')) ? $node->get('field_categoria')->target_id : '',
      '#required' => TRUE,
    ];

    // Campo imagen
    $form['field_news_image'] = [
      '#type' => 'managed_file',
      '#title' => 'Imagen',
      '#upload_location' => 'public://news_images/',
      '#default_value' => ($node && $node->hasField('field_news_image')) ? $node->get('field_news_image')->target_id : '',
      '#upload_validators' => ['file_validate_extensions' => ['png jpg jpeg gif']],
    ];

    if ($node) {
      $form['nid'] = ['#type' => 'hidden', '#value' => $nid];
    }

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $node ? 'Actualizar noticia' : 'Crear noticia',
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $node = isset($values['nid']) ? Node::load($values['nid']) : Node::create(['type' => 'news']);
    $node->setTitle($values['title']);

    if ($node->hasField('body')) {
      $node->set('body', ['value' => $values['body']['value'], 'format' => $values['body']['format']]);
    }

    if ($node->hasField('field_categoria')) {
      $node->set('field_categoria', ['target_id' => $values['field_categoria']]);
    }

    if ($node->hasField('field_news_image') && !empty($values['field_news_image'])) {
      $file = \Drupal\file\Entity\File::load($values['field_news_image'][0]);
      $file->setPermanent();
      $file->save();
      $node->set('field_news_image', ['target_id' => $file->id(), 'alt' => $values['title']]);
    }

    $node->setPublished(TRUE);
    $node->save();

    $this->messenger()->addMessage('Noticia guardada correctamente.');
    $form_state->setRedirect('news_custom.list');
  }
}