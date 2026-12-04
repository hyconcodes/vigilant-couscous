<?php

namespace App\Enums;

enum BuildOrigin: string
{
    case Mentor = 'mentor';
    case AiLearner = 'ai_learner';
}
