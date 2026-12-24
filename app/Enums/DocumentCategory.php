<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case LectureMaterial = 'lecture_material';
    case PracticumModule = 'practicum_module';
    case Administration = 'administration';
    case Reference = 'reference';

    public function label(): string
    {
        return match ($this) {
            self::LectureMaterial => 'Materi Kuliah',
            self::PracticumModule => 'Modul Praktikum',
            self::Administration => 'Administrasi',
            self::Reference => 'Referensi',
        };
    }
}
