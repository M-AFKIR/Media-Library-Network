<?php

namespace App\Form;

use App\Entity\Adherent;
use App\Entity\FormuleAbonnement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdherentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email')
            # give each role a name 
            ->add('roles', ChoiceType::class, [
                'choices' => [
                    'Adhérent' => 'ROLE_USER',
                    'Bibliothécaire' => 'ROLE_LIBRARIAN',
                    'Administrateur' => 'ROLE_ADMIN',
                ],
                'multiple' => true,
                'expanded' => true,
            ])
            ->add('password')
            ->add('nom')
            ->add('prenom')
            ->add('numeroCarte')
            ->add('penalitesDues')
            ->add('formule', EntityType::class, [
                'class' => FormuleAbonnement::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Adherent::class,
        ]);
    }
}
