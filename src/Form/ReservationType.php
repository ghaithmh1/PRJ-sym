<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Formulaire de réservation côté client (pas de champ client ni statut : imposés par le serveur). */
class ReservationType extends AbstractType
{
    public const HEURE_OUVERTURE = 12;
    public const HEURE_FERMETURE = 23;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateReservation', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'help' => sprintf('Ouvert tous les jours de %dh à %dh.', self::HEURE_OUVERTURE, self::HEURE_FERMETURE),
                'constraints' => [
                    new Assert\LessThan('+3 months', message: 'Réservation possible jusqu\'à 3 mois à l\'avance.'),
                    new Assert\Callback(function (?\DateTimeImmutable $date, ExecutionContextInterface $context) {
                        $heure = $date ? (int) $date->format('G') : null;
                        if (null !== $heure && ($heure < self::HEURE_OUVERTURE || $heure >= self::HEURE_FERMETURE)) {
                            $context->buildViolation('Le restaurant est fermé à cette heure-là.')->addViolation();
                        }
                    }),
                ],
            ])
            ->add('nbPersonnes', IntegerType::class, ['label' => 'Nombre de personnes', 'attr' => ['min' => 1, 'max' => 20]])
            ->add('commentaire', TextareaType::class, [
                'label' => 'Demande particulière',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Anniversaire, chaise bébé, terrasse…'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            // Le groupe "creation" active la règle "date dans le futur"
            'validation_groups' => ['Default', 'creation'],
        ]);
    }
}
