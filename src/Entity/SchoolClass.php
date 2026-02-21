<?php

namespace App\Entity;

use App\Repository\SchoolClassRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SchoolClassRepository::class)]
class SchoolClass
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    private ?string $name = null;

    #[ORM\Column(length: 64)]
    private ?string $category = null;

    /**
     * @var Collection<int, Student>
     */
    #[ORM\OneToMany(
        targetEntity: Student::class,
        mappedBy: 'schoolClass',
        orphanRemoval: true,
        cascade: ['persist']
    )]
    private Collection $students;

    /**
     * @var Collection<int, SnackAttendance>
     */
    #[ORM\OneToMany(
        targetEntity: SnackAttendance::class,
        mappedBy: 'schoolClass',
        orphanRemoval: true,
        cascade: ['persist']
    )]
    private Collection $snackAttendances;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $lastSubmittedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function __construct()
    {
        $this->students = new ArrayCollection();
        $this->snackAttendances = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @return Collection<int, Student>
     */
    public function getStudents(): Collection
    {
        return $this->students;
    }

    public function addStudent(Student $student): static
    {
        if (!$this->students->contains($student)) {
            $this->students->add($student);
            $student->setSchoolClass($this);
        }

        return $this;
    }

    public function removeStudent(Student $student): static
    {
        if ($this->students->removeElement($student)) {
            // set the owning side to null (unless already changed)
            if ($student->getSchoolClass() === $this) {
                $student->setSchoolClass(null);
            }
        }

        return $this;
    }

    public function getStudentCount(): int
    {
        return $this->students
            ->filter(function (Student $student) {
                return null === $student->getDeletedAt();
            })
            ->count()
        ;
    }

    /**
     * @return Collection<int, SnackAttendance>
     */
    public function getSnackAttendances(): Collection
    {
        return $this->snackAttendances;
    }

    public function addSnackAttendance(SnackAttendance $snackAttendance): static
    {
        if (!$this->snackAttendances->contains($snackAttendance)) {
            $this->snackAttendances->add($snackAttendance);
            $snackAttendance->setSchoolClass($this);
        }

        return $this;
    }

    public function removeSnackAttendance(SnackAttendance $snackAttendance): static
    {
        if ($this->snackAttendances->removeElement($snackAttendance)) {
            // set the owning side to null (unless already changed)
            if ($snackAttendance->getSchoolClass() === $this) {
                $snackAttendance->setSchoolClass(null);
            }
        }

        return $this;
    }

    public function getLastSubmittedAt(): ?\DateTimeInterface
    {
        return $this->lastSubmittedAt;
    }

    public function setLastSubmittedAt(?\DateTimeInterface $lastSubmittedAt): static
    {
        $this->lastSubmittedAt = $lastSubmittedAt;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }
}
