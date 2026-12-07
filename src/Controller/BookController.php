<?php

namespace App\Controller;

use App\Entity\Book;
use App\Form\BookType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class BookController extends AbstractController
{
    #[Route('/', name: 'book_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('book/index.html.twig', [
            'books' => $em->getRepository(Book::class)->findAll(),
        ]);
    }

    #[Route('/books/new', name: 'book_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $book = new Book();
        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploadCover($form->get('cover')->getData(), $book, $slugger);
            $em->persist($book);
            $em->flush();

            $this->addFlash('success', 'Книга успешно добавлена в каталог!');
            return $this->redirectToRoute('book_index');
        }

        return $this->render('book/form.html.twig', ['form' => $form, 'title' => 'Добавить книгу']);
    }

    #[Route('/books/{id}/edit', name: 'book_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Book $book, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('cover')->getData();
            if ($file) {
                $this->removeCover($book->getCoverFilename());
                $this->uploadCover($file, $book, $slugger);
            }
            $em->flush();

            $this->addFlash('info', 'Данные книги обновлены!');
            return $this->redirectToRoute('book_index');
        }

        return $this->render('book/form.html.twig', ['form' => $form, 'title' => 'Редактировать книгу']);
    }

    #[Route('/books/{id}/delete', name: 'book_delete', methods: ['POST'])]
    public function delete(Request $request, Book $book, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$book->getId(), $request->request->get('_token'))) {
            $this->removeCover($book->getCoverFilename());
            $em->remove($book);
            $em->flush();

            $this->addFlash('warning', 'Книга удалена из каталога.');
        }

        return $this->redirectToRoute('book_index');
    }

    private function uploadCover($file, Book $book, SluggerInterface $slugger): void
    {
        if (!$file) return;
        $safeName = $slugger->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $ext = strtolower($file->getClientOriginalExtension());
        $newName = $safeName.'-'.uniqid().'.'.$ext;

        try {
            $file->move($this->getParameter('kernel.project_dir').'/public/uploads/covers', $newName);
            $book->setCoverFilename($newName);
        } catch (FileException $e) {
            $this->addFlash('danger', 'Ошибка загрузки файла.');
        }
    }

    private function removeCover(?string $filename): void
    {
        if (!$filename) return;
        $fs = new Filesystem();
        $path = $this->getParameter('kernel.project_dir').'/public/uploads/covers/'.$filename;
        if ($fs->exists($path)) {
            $fs->remove($path);
        }
    }
}
