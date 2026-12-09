<?php

namespace App\Form;

use App\Entity\Contact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire HTML du contact.
 * Les attributs "attr" (required, minlength, maxlength, type=email)
 * donnent la vérification côté front (navigateur).
 * Les #[Assert] de l'entité restent la vraie vérification côté serveur.
 */
class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'attr' => [
                    'maxlength' => 255,
                    'placeholder' => 'jean.dupont@mail.fr',
                ],
            ])
            ->add('object', TextType::class, [
                'label' => 'Objet',
                'help' => 'Entre 10 et 50 caractères.',
                'attr' => [
                    'minlength' => 10,
                    'maxlength' => 50,
                ],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Message',
                'help' => 'Entre 10 et 5000 caractères.',
                'attr' => [
                    'minlength' => 10,
                    'maxlength' => 5000,
                    'rows' => 6,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Contact::class,
        ]);
    }
}
