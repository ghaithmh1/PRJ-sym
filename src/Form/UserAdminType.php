<?php

namespace App\Form;

use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;

/** Formulaire profil + case "administrateur", réservé à l'admin. */
class UserAdminType extends ProfileFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder->add('isAdmin', CheckboxType::class, [
            'label' => 'Administrateur',
            'mapped' => false,
            'required' => false,
            'data' => $options['data']?->isAdmin() ?? false,
        ]);
    }
}
