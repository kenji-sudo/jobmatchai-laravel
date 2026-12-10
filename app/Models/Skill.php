<?php

namespace App\Models;

use App\Enums\SkillCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Skills_Ontology entry: canonical name + aliases. */
class Skill extends Model
{
    use HasFactory;

    protected $table = 'skills_ontology';

    protected $fillable = ['canonical_name', 'category', 'aliases', 'description'];

    protected function casts(): array
    {
        return ['category' => SkillCategory::class, 'aliases' => 'array'];
    }

    /** @return list<string> canonical name followed by aliases */
    public function terms(): array
    {
        return array_values(array_unique(array_filter(array_map('trim',
            array_merge([$this->canonical_name], $this->aliases ?? [])))));
    }
}
