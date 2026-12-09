<?php

namespace App\Enums;

enum ToolType: string
{
    case Calculator = 'calculator';
    case AiTool = 'ai_tool';
    case DeveloperUtility = 'developer_utility';
    case Ecommerce = 'ecommerce';
    case Creator = 'creator';
    case Seo = 'seo';
    case Cloud = 'cloud';
    case India = 'india';
    case Energy = 'energy';
    case Utility = 'utility';

    public function label(): string
    {
        return match ($this) {
            self::Calculator => 'Calculator',
            self::AiTool => 'AI & LLM Tool',
            self::DeveloperUtility => 'Developer Utility',
            self::Ecommerce => 'E-Commerce & Business',
            self::Creator => 'Creator Economy',
            self::Seo => 'SEO & Web Tool',
            self::Cloud => 'Cloud & FinOps',
            self::India => 'India Calculator',
            self::Energy => 'Solar & Energy',
            self::Utility => 'Productivity Utility',
        };
    }
}
