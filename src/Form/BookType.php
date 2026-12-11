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
    // buildForm описывает поля формы через цепочку вызовов add()
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // EntityType сам лезет в БД за записями Author и строит выпадающий список <select>
            ->add('author', EntityType::class, [
                'class' => Author::class,
                'choice_label' => 'fullName', // какое поле показать текстом в списке
                'label' => 'Автор',
            ])
            // EntityType подтягивает все жанры из таблицы Genre в выпадающий список
            ->add('genre', EntityType::class, [
                'class' => Genre::class,
                'choice_label' => 'name',
                'label' => 'Жанр',
            ])
            // обычное текстовое поле <input type="text">
            ->add('title', TextType::class, ['label' => 'Название книги'])
            // числовое поле <input type="number">
            ->add('pages', IntegerType::class, ['label' => 'Страниц'])
            ->add('publishYear', IntegerType::class, ['label' => 'Год издания'])
            // многострочное поле <textarea>, required => false отключает обязательность в HTML
            ->add('description', TextareaType::class, [
                'label' => 'Аннотация',
                'required' => false,
            ])
            // поле загрузки файла <input type="file">
            ->add('cover', FileType::class, [
                'label' => 'Обложка (JPG/PNG)',
                // mapped => false отвязывает поле от сущности, иначе симфони попытается записать объект файла в строковое поле БД
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    // Callback позволяет написать свою проверку через функцию, чтобы не зависеть от расширения php_fileinfo
                    new Callback(function ($file, ExecutionContextInterface $context) {
                        // если файл не прикрепили, просто выходим из проверки
                        if ($file === null) {
                            return;
                        }

                        // strtolower переводит расширение в нижний регистр, in_array проверяет его по списку разрешенных
                        $ext = strtolower($file->getClientOriginalExtension());
                        if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                            // buildViolation + addViolation вешают текст ошибки валидации прямо на это поле формы
                            $context->buildViolation('Можно загружать только JPG или PNG')->addViolation();
                        }

                        // getSize возвращает размер файла в байтах, сравниваем с лимитом 5 МБ
                        if ($file->getSize() > 5 * 1024 * 1024) {
                            $context->buildViolation('Файл слишком большой, максимум 5 МБ')->addViolation();
                        }
                    }),
                ],
            ]);
    }

    // configureOptions + setDefaults задают настройки формы, data_class привязывает ее к классу Book
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Book::class]);
    }
}
