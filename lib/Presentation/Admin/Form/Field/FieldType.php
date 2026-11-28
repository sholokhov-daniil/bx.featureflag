<?php

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field;

enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case EntitySelector = 'entity-selector';
}