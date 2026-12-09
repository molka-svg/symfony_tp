<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * API JSON : POST /contact, GET /contact/{id}, PATCH /contact/{id}
 */
class ContactController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly ContactRepository $contactRepository,
    ) {
    }

    #[Route('/contact', name: 'contact_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $contact = new Contact();

        // Lecture du JSON + validation (400 / 422)
        $error = $this->fillAndValidate($request, $contact);
        if ($error !== null) {
            return $error;
        }

        // Règle : pas deux contacts avec le même email en moins d'une minute (429)
        $oneMinuteAgo = new \DateTimeImmutable('-1 minute');
        if ($this->contactRepository->existsRecentByEmail($contact->getEmail(), $oneMinuteAgo)) {
            return $this->json(
                ['error' => "Un contact a déjà été enregistré avec cet email il y a moins d'une minute. Réessayez plus tard."],
                Response::HTTP_TOO_MANY_REQUESTS // 429
            );
        }

        $this->em->persist($contact);
        $this->em->flush();

        return $this->json($contact, Response::HTTP_CREATED); // 201
    }

    #[Route('/contact/{id}', name: 'contact_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $contact = $this->contactRepository->find($id);
        if ($contact === null) {
            return $this->notFound($id);
        }

        return $this->json($contact, Response::HTTP_OK); // 200
    }

    #[Route('/contact/{id}', name: 'contact_update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $contact = $this->contactRepository->find($id);
        if ($contact === null) {
            return $this->notFound($id);
        }

        // Lecture du JSON + validation (400 / 422)
        $error = $this->fillAndValidate($request, $contact);
        if ($error !== null) {
            // On annule les modifications faites sur l'objet en mémoire
            $this->em->refresh($contact);

            return $error;
        }

        // Pas besoin de persist() : Doctrine suit déjà cet objet.
        // flush() déclenche onPreUpdate() qui met à jour dateOfUpdate.
        $this->em->flush();

        return $this->json($contact, Response::HTTP_OK); // 200
    }

    /**
     * Lit le JSON de la requête, remplit le contact et le valide.
     * Renvoie une réponse d'erreur (400 ou 422), ou null si tout est valide.
     */
    private function fillAndValidate(Request $request, Contact $contact): ?JsonResponse
    {
        try {
            $data = $request->toArray();
        } catch (JsonException) {
            return $this->json(
                ['error' => 'Le corps de la requête doit être un JSON valide.'],
                Response::HTTP_BAD_REQUEST // 400
            );
        }

        foreach (['email', 'object', 'content'] as $field) {
            if (isset($data[$field]) && !is_string($data[$field])) {
                return $this->json(
                    ['error' => sprintf('Le champ "%s" doit être une chaîne de caractères.', $field)],
                    Response::HTTP_BAD_REQUEST // 400
                );
            }
        }

        $contact->setEmail($data['email'] ?? null);
        $contact->setObject($data['object'] ?? null);
        $contact->setContent($data['content'] ?? null);

        $violations = $this->validator->validate($contact);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()] = $violation->getMessage();
            }

            return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY); // 422
        }

        return null;
    }

    private function notFound(int $id): JsonResponse
    {
        return $this->json(
            ['error' => sprintf("Aucun contact trouvé avec l'id %d.", $id)],
            Response::HTTP_NOT_FOUND // 404
        );
    }
}
