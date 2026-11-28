<?php

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field;

class TextareaField extends TextField
{
    /**
     * Тип данных свойства
     *
     * @var FieldType
     */
    protected FieldType $type = FieldType::Textarea;
}