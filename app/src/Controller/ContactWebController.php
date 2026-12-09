<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Form\ContactType;
use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages HTML : liste filtrable, création, modification.
 */
class ContactWebController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ContactRepository $contactRepository,
    ) {
    }

    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(): RedirectResponse
    {
        return $this->redirectToRoute('contact_index');
    }

    #[Route('/contacts', name: 'contact_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        // Filtres lus dans l'URL : /contacts?email=...&object=...&from=2026-12-01&to=2026-12-31
        $filters = [
            'email' => trim($request->query->getString('email')),
            'object' => trim($request->query->getString('object')),
            'from' => $request->query->getString('from'),
            'to' => $request->query->getString('to'),
        ];

        $contacts = $this->contactRepository->findByFilters(
            $filters['email'] !== '' ? $filters['email'] : null,
            $filters['object'] !== '' ? $filters['object'] : null,
            $this->parseDate($filters['from']),
            $this->parseDate($filters['to']),
        );

        return $this->render('contact/index.html.twig', [
            'contacts' => $contacts,
            'filters' => $filters,
        ]);
    }

    #[Route('/contacts/new', name: 'contact_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $contact = new Contact();
        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Même règle que l'API : pas le même email en moins d'une minute
            $oneMinuteAgo = new \DateTimeImmutable('-1 minute');
            if ($this->contactRepository->existsRecentByEmail($contact->getEmail(), $oneMinuteAgo)) {
                $form->get('email')->addError(new FormError(
                    "Un contact a déjà été enregistré avec cet email il y a moins d'une minute. Réessayez plus tard."
                ));
            } else {
                $this->em->persist($contact);
                $this->em->flush();

                $this->addFlash('success', sprintf('Contact n°%d créé avec succès.', $contact->getId()));

                return $this->redirectToRoute('contact_index', [], Response::HTTP_SEE_OTHER);
            }
        }

        // render() renvoie automatiquement 422 si le formulaire est soumis et invalide
        return $this->render('contact/form.html.twig', [
            'form' => $form,
            'title' => 'Nouveau contact',
        ]);
    }

    #[Route('/contacts/{id}/edit', name: 'contact_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(int $id, Request $request): Response
    {
        $contact = $this->contactRepository->find($id);
        if ($contact === null) {
            throw $this->createNotFoundException(sprintf("Aucun contact trouvé avec l'id %d.", $id));
        }

        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush(); // onPreUpdate() met à jour dateOfUpdate

            $this->addFlash('success', sprintf('Contact n°%d modifié avec succès.', $contact->getId()));

            return $this->redirectToRoute('contact_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('contact/form.html.twig', [
            'form' => $form,
            'title' => sprintf('Modifier le contact n°%d', $contact->getId()),
            'contact' => $contact,
        ]);
    }

    /**
     * Transforme "2026-12-09" en objet date, ou null si vide / invalide.
     */
    private function parseDate(string $value): ?\DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false ? $date : null;
    }
}
