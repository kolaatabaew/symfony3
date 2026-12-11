<?php

namespace App\Controller;

use App\Entity\Book;
use App\Form\BookType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BookController extends AbstractController
{
    // Route привязывает адрес '/' к методу, $em для работы с БД симфони подставляет сама
    #[Route('/', name: 'book_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        // getRepository берет менеджер таблицы Book, findAll делает SELECT * FROM book
        $books = $em->getRepository(Book::class)->findAll();

        // render компилирует Twig-шаблон, передает туда массив переменных и возвращает HTML-ответ
        return $this->render('book/index.html.twig', [
            'books' => $books,
        ]);
    }

    #[Route('/books/new', name: 'book_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $book = new Book();
        // createForm создает объект формы по шаблону BookType и связывает его с $book
        $form = $this->createForm(BookType::class, $book);
        // handleRequest ловит данные из POST-запроса, раскидывает их по сеттерам $book и запускает валидацию
        $form->handleRequest($request);

        // isSubmitted проверяет факт отправки формы, isValid проверяет что все правила Assert и Callback прошли без ошибок
        if ($form->isSubmitted() && $form->isValid()) {
            // get('cover')->getData() достает объект загруженного файла UploadedFile из отвязанного поля
            $file = $form->get('cover')->getData();
            if ($file) {
                // uniqid генерит случайное имя, getClientOriginalExtension берет расширение исходного файла
                $newFilename = uniqid() . '.' . $file->getClientOriginalExtension();
                // getParameter('kernel.project_dir') возвращает полный путь к корневой папке проекта
                $folder = $this->getParameter('kernel.project_dir') . '/public/uploads/covers';
                // move переносит файл из временной системной папки PHP в нашу папку public/uploads/covers
                $file->move($folder, $newFilename);
                $book->setCoverFilename($newFilename);
            }

            // persist подготавливает новый объект к записи, flush реально делает INSERT в базу
            $em->persist($book);
            $em->flush();

            // addFlash кладет одноразовое сообщение в сессию, оно покажется один раз после редиректа
            $this->addFlash('success', 'Книга успешно добавлена!');
            // redirectToRoute делает перенаправление по имени маршрута, чтобы при F5 форма не отправилась повторно
            return $this->redirectToRoute('book_index');
        }

        // если форму еще не отправили или есть ошибки валидации — рисуем страницу с формой и ошибками
        return $this->render('book/form.html.twig', [
            'form' => $form,
            'title' => 'Добавить книгу',
        ]);
    }

    // симфони сам находит книгу в БД по {id} из роута через MapEntity, если записи нет отдаст 404
    #[Route('/books/{id}/edit', name: 'book_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Book $book, EntityManagerInterface $em): Response
    {
        // createForm сразу заполняет поля формы текущими данными из объекта $book
        $form = $this->createForm(BookType::class, $book);
        // handleRequest записывает новые данные из запроса поверх старых и проверяет их
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // проверяем, загрузили ли новую картинку взамен старой
            $file = $form->get('cover')->getData();
            if ($file) {
                $folder = $this->getParameter('kernel.project_dir') . '/public/uploads/covers';
                // Filesystem это компонент симфони для работы с файлами и папками на диске
                $fs = new Filesystem();

                // если у книги уже была обложка — удаляем старый файл с диска, чтобы не копился мусор
                if ($book->getCoverFilename()) {
                    $oldPath = $folder . '/' . $book->getCoverFilename();
                    // exists проверяет наличие файла на диске, remove физически удаляет его
                    if ($fs->exists($oldPath)) {
                        $fs->remove($oldPath);
                    }
                }

                // сохраняем новую картинку и обновляем имя файла в сущности
                $newFilename = uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move($folder, $newFilename);
                $book->setCoverFilename($newFilename);
            }

            // persist тут не нужен, объект уже отслеживается Doctrine — flush сам сделает UPDATE
            $em->flush();

            // кидаем одноразовое синее уведомление в сессию и возвращаем на главную
            $this->addFlash('info', 'Данные книги обновлены!');
            return $this->redirectToRoute('book_index');
        }

        // открываем тот же самый шаблон формы, но с заголовком редактирования
        return $this->render('book/form.html.twig', [
            'form' => $form,
            'title' => 'Редактировать книгу',
        ]);
    }

    // удаление разрешаем только методом POST, чтобы нельзя было удалить запись по обычной ссылке
    #[Route('/books/{id}/delete', name: 'book_delete', methods: ['POST'])]
    public function delete(Request $request, Book $book, EntityManagerInterface $em): Response
    {
        // isCsrfTokenValid сверяет секретный токен из скрытого поля формы с токеном в сессии
        if ($this->isCsrfTokenValid('delete' . $book->getId(), $request->request->get('_token'))) {
            // перед удалением записи из БД стираем привязанный файл с диска
            if ($book->getCoverFilename()) {
                $fs = new Filesystem();
                $path = $this->getParameter('kernel.project_dir') . '/public/uploads/covers/' . $book->getCoverFilename();
                if ($fs->exists($path)) {
                    $fs->remove($path);
                }
            }

            // remove помечает запись на удаление, flush выполняет DELETE в базе
            $em->remove($book);
            $em->flush();

            // выводим предупреждение об удалении после редиректа
            $this->addFlash('warning', 'Книга удалена.');
        }

        // возвращаем пользователя обратно к списку книг
        return $this->redirectToRoute('book_index');
    }
}
