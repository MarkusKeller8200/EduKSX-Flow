<?php

namespace App\Models;

/**
 * Review einer Vorlage.
 *
 * @property string $template_id
 * @property string $reviewed_on
 * @property string $outcome
 * @property string|null $remark
 * @property string|null $occasion
 */
class TemplateReview extends FlowModel
{
    protected $table = 'template_reviews';
}
