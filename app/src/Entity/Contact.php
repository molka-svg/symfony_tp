<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "L'email \"{{ value }}\" n'est pas valide.")]
    #[Assert\Length(max: 255, maxMessage: "L'email doit faire au maximum {{ limit }} caractères.")]
    private ?string $email = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "L'objet est obligatoire.")]
    #[Assert\Length(
        min: 10,
        max: 50,
        minMessage: "L'objet doit faire au moins {{ limit }} caractères.",
        maxMessage: "L'objet doit faire au maximum {{ limit }} caractères."
    )]
    private ?string $object = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: "Le contenu est obligatoire.")]
    #[Assert\Length(
        min: 10,
        max: 5000,
        minMessage: "Le contenu doit faire au moins {{ limit }} caractères.",
        maxMessage: "Le contenu doit faire au maximum {{ limit }} caractères."
    )]
    private ?string $content = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateOfCreation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateOfUpdate = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getObject(): ?string
    {
        return $this->object;
    }

    public function setObject(?string $object): static
    {
        $this->object = $object;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getDateOfCreation(): ?\DateTimeImmutable
    {
        return $this->dateOfCreation;
    }

    public function getDateOfUpdate(): ?\DateTimeImmutable
    {
        return $this->dateOfUpdate;
    }

    // Appelée automatiquement par Doctrine juste avant le premier INSERT
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->dateOfCreation = $now;
        $this->dateOfUpdate = $now;
    }

    // Appelée automatiquement par Doctrine juste avant chaque UPDATE
    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->dateOfUpdate = new \DateTimeImmutable();
    }
}
