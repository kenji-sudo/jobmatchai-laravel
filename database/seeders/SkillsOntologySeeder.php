<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

/** Starter Skills_Ontology: canonical names + aliases so different wording maps to one term. */
class SkillsOntologySeeder extends Seeder
{
    public const SKILLS = [
        'technical' => [
            'PHP' => [], 'Laravel' => [], 'C#' => ['C Sharp', 'CSharp'], 'ASP.NET Core' => ['ASP.NET', '.NET Core', 'dotnet'],
            'Java' => [], 'Python' => [], 'JavaScript' => ['JS', 'ECMAScript'], 'TypeScript' => [],
            'HTML' => ['HTML5'], 'CSS' => ['CSS3'], 'Tailwind CSS' => ['Tailwind'], 'Bootstrap' => [],
            'React' => ['ReactJS', 'React.js'], 'Vue.js' => ['Vue', 'VueJS'], 'Node.js' => ['NodeJS'],
            'SQL' => ['Structured Query Language'], 'MySQL' => [], 'PostgreSQL' => ['Postgres'], 'Microsoft SQL Server' => ['MSSQL', 'SQL Server'],
            'Git' => ['GitHub', 'GitLab', 'Version Control'], 'REST API' => ['RESTful API', 'RESTful', 'Web API'],
            'Docker' => [], 'Linux' => ['Ubuntu'], 'Networking' => ['TCP/IP', 'Computer Networking', 'CCNA Networking'],
            'Technical Support' => ['IT Support', 'Help Desk', 'Helpdesk', 'Desktop Support'],
            'Troubleshooting' => [], 'Microsoft Office' => ['MS Office', 'MS Word', 'PowerPoint'], 'Microsoft Excel' => ['Excel', 'MS Excel', 'Spreadsheets'],
            'Data Analysis' => ['Data Analytics'], 'Power BI' => ['PowerBI'], 'Machine Learning' => [],
            'UI/UX Design' => ['UI Design', 'UX Design', 'User Experience'], 'Figma' => [], 'Graphic Design' => ['Adobe Photoshop', 'Photoshop', 'Canva'],
            'Cybersecurity' => ['Information Security', 'Cyber Security'], 'Cloud Computing' => ['AWS', 'Azure', 'Google Cloud'],
            'Software Testing' => ['QA Testing', 'Quality Assurance', 'Unit Testing'], 'Agile' => ['Scrum', 'Kanban'],
            'Bookkeeping' => [], 'Accounting' => ['Financial Accounting'], 'Auditing' => ['Audit'], 'Taxation' => ['Tax Preparation'],
            'Digital Marketing' => ['Social Media Marketing', 'SEO'], 'Sales' => [],
            'Customer Service' => ['Customer Support', 'Client Service', 'Call Center'], 'Front Office Operations' => ['Front Desk', 'Reception'],
            'Food and Beverage Service' => ['F&B Service', 'F&B'], 'Housekeeping' => [], 'Tour Operations' => ['Travel Operations', 'Ticketing'],
            'Patient Care' => ['Nursing Care'], 'Data Entry' => ['Encoding'], 'Human Resources' => ['HR', 'Recruitment'],
        ],
        'soft' => [
            'Communication' => ['Communication Skills', 'Verbal Communication', 'Written Communication'],
            'Teamwork' => ['Collaboration', 'Team Player'], 'Problem Solving' => ['Problem-Solving', 'Critical Thinking', 'Analytical Skills'],
            'Leadership' => ['Team Leadership'], 'Time Management' => ['Prioritization'], 'Adaptability' => ['Flexibility'],
            'Attention to Detail' => ['Detail-Oriented', 'Detail Oriented'], 'Customer Focus' => ['Customer Orientation'],
            'English Proficiency' => ['Fluent in English', 'English Communication'], 'Project Management' => ['Project Coordination'],
        ],
        'certification' => [
            'Cisco CCNA' => ['CCNA', 'Cisco Certified Network Associate'], 'CompTIA A+' => ['A+ Certification'],
            'CompTIA Security+' => ['Security+'], 'AWS Certified Cloud Practitioner' => ['AWS Cloud Practitioner'],
            'Microsoft Office Specialist' => ['MOS Certification'], 'TESDA NC II' => ['NC II', 'National Certificate II'],
            'Certified Public Accountant' => ['CPA'], 'Google Data Analytics Certificate' => ['Google Data Analytics'],
            'Licensed Professional Teacher' => ['LPT'], 'Registered Nurse' => ['RN License'],
        ],
    ];

    public function run(): void
    {
        foreach (self::SKILLS as $category => $skills) {
            foreach ($skills as $name => $aliases) {
                Skill::updateOrCreate(['canonical_name' => $name], ['category' => $category, 'aliases' => $aliases]);
            }
        }
    }
}
