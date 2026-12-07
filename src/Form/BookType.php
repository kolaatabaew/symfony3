<?php

namespace App\Form;

use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Genre;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class BookType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('author', EntityType::class, [
                'class' => Author::class,
                'choice_label' => 'fullName',
                'label' => 'Автор',
            ])
            ->add('genre', EntityType::class, [
                'class' => Genre::class,
                'choice_label' => 'name',
                'label' => 'Жанр',
            ])
            ->add('title', TextType::class, [
                'label' => 'Название книги',
            ])
            ->add('pages', IntegerType::class, [
                'label' => 'Страниц',
            ])
            ->add('publishYear', IntegerType::class, [
                'label' => 'Год издания',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Аннотация',
                'required' => false,
            ])
            ->add('cover', FileType::class, [
                'label' => 'Обложка (JPG/PNG)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Callback(function ($file, ExecutionContextInterface $context) {
                        if (!$file) {
                            return;
                        }
                        $ext = strtolower($file->getClientOriginalExtension());
                        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                            $context->buildViolation('Допустимы только файлы JPG и PNG')->addViolation();
                        }
                        if ($file->getSize() > 5 * 1024 * 1024) {
                            $context->buildViolation('Размер файла не должен превышать 5 МБ')->addViolation();
                        }
                    }),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Book::class,
        ]);
    }
}
