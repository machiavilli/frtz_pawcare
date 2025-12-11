<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AboutController extends AbstractController
{
    #[Route('/about', name: 'app_about')]
    public function index(): Response
    {
        return $this->render('about/index.html.twig', [
            'team' => [
                [
                    'name' => 'John Doe',
                    'role' => 'Founder & CEO',
                    'bio' => 'Passionate about creating amazing experiences for our customers.',
                    'image' => 'https://randomuser.me/api/portraits/men/32.jpg'
                ],
                [
                    'name' => 'Jane Smith',
                    'role' => 'Product Manager',
                    'bio' => 'Ensuring our products meet the highest standards of quality.',
                    'image' => 'https://randomuser.me/api/portraits/women/44.jpg'
                ],
                [
                    'name' => 'Mike Johnson',
                    'role' => 'Lead Developer',
                    'bio' => 'Building the technology that powers our platform.',
                    'image' => 'https://randomuser.me/api/portraits/men/22.jpg'
                ],
            ],
            'stats' => [
                ['value' => '10,000+', 'label' => 'Happy Customers'],
                ['value' => '5+', 'label' => 'Years in Business'],
                ['value' => '24/7', 'label' => 'Customer Support'],
                ['value' => '100%', 'label' => 'Satisfaction Guaranteed'],
            ],
            'mission' => "We're dedicated to providing high-quality products and exceptional customer service. Our mission is to make online shopping easy, enjoyable, and accessible to everyone."
        ]);
    }
}
