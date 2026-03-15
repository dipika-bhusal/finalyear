<?php
class SentimentAnalyzer {
    private $positive_words = [
        'good', 'great', 'excellent', 'amazing', 'wonderful', 'fantastic', 'brilliant',
        'awesome', 'perfect', 'love', 'happy', 'best', 'beautiful', 'nice', 'positive',
        'outstanding', 'superb', 'terrific', 'fabulous', 'marvelous'
    ];

    private $negative_words = [
        'bad', 'terrible', 'awful', 'horrible', 'poor', 'worst', 'hate', 'disappointing',
        'negative', 'wrong', 'ugly', 'difficult', 'hard', 'problem', 'issue', 'fail',
        'failure', 'disaster', 'waste', 'useless'
    ];

    public function analyze($text) {
        $text = strtolower($text);
        $words = str_word_count($text, 1);
        
        $positive_count = 0;
        $negative_count = 0;
        
        foreach ($words as $word) {
            if (in_array($word, $this->positive_words)) {
                $positive_count++;
            }
            if (in_array($word, $this->negative_words)) {
                $negative_count++;
            }
        }
        
        $total = $positive_count + $negative_count;
        if ($total === 0) {
            return 0;
        }
        
        return ($positive_count - $negative_count) / $total;
    }
} 