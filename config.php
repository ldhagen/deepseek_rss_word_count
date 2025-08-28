<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration and helper functions
header('Content-Type: text/html; charset=UTF-8');

// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ... rest of your config.php code remains the same ...

// Configuration and helper functions
header('Content-Type: text/html; charset=UTF-8');

// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// JSON file paths
define('FEEDS_FILE', 'feeds.json');
define('STOPWORDS_FILE', 'stopwords.json');

// Default stopwords
$default_stopwords = [
    'the', 'and', 'to', 'of', 'a', 'in', 'that', 'is', 'it', 'with',
    'for', 'on', 'as', 'was', 'by', 'at', 'an', 'be', 'this', 'have',
    'from', 'or', 'which', 'one', 'you', 'we', 'are', 'all', 'your',
    'their', 'what', 'our', 'us', 'has', 'had', 'but', 'not', 'they',
    'i', 'he', 'she', 'his', 'her', 'him', 'them', 'so', 'if', 'about',
    'who', 'get', 'like', 'just', 'my', 'me', 'more', 'out', 'up', 'some',
    'will', 'how', 'when', 'where', 'why', 'can', 'should', 'would', 'could'
];

// Simple HTML sanitization
function sanitize_output($string) {
    if ($string === null) return '';
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Load or create JSON files
function load_json($file, $default = []) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $data ?: $default;
        }
    }
    file_put_contents($file, json_encode($default, JSON_PRETTY_PRINT));
    return $default;
}

function save_json($file, $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

// Fetch RSS feed content
function fetch_rss($url) {
    // Use file_get_contents with stream context
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: RSS Word Counter/1.0\r\n",
            'timeout' => 30,
            'follow_location' => 1,
            'max_redirects' => 5
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ]
    ]);
    
    try {
        $response = @file_get_contents($url, false, $context);
        if ($response !== false) {
            return $response;
        }
    } catch (Exception $e) {
        error_log("Failed to fetch RSS: " . $e->getMessage());
    }
    
    return false;
}

// Simple string to lowercase
function str_lower($string) {
    return strtolower($string);
}

// Simple RSS content extractor using regex
function parse_rss_content($rss_content) {
    $content = '';
    
    // Remove CDATA sections
    $rss_content = preg_replace('/<!\[CDATA\[(.*?)\]\]>/is', '$1', $rss_content);
    
    // Decode HTML entities
    $rss_content = html_entity_decode($rss_content);
    
    // Extract text between item tags
    if (preg_match_all('/<item>(.*?)<\/item>/is', $rss_content, $item_matches)) {
        foreach ($item_matches[1] as $item) {
            // Extract title
            if (preg_match('/<title>(.*?)<\/title>/is', $item, $title_match)) {
                $content .= ' ' . strip_tags($title_match[1]);
            }
            // Extract description
            if (preg_match('/<description>(.*?)<\/description>/is', $item, $desc_match)) {
                $content .= ' ' . strip_tags($desc_match[1]);
            }
            // Extract content:encoded
            if (preg_match('/<content:encoded>(.*?)<\/content:encoded>/is', $item, $content_match)) {
                $content .= ' ' . strip_tags($content_match[1]);
            }
        }
    } else {
        // Try Atom format
        if (preg_match_all('/<entry>(.*?)<\/entry>/is', $rss_content, $entry_matches)) {
            foreach ($entry_matches[1] as $entry) {
                // Extract title
                if (preg_match('/<title>(.*?)<\/title>/is', $entry, $title_match)) {
                    $content .= ' ' . strip_tags($title_match[1]);
                }
                // Extract summary
                if (preg_match('/<summary>(.*?)<\/summary>/is', $entry, $summary_match)) {
                    $content .= ' ' . strip_tags($summary_match[1]);
                }
                // Extract content
                if (preg_match('/<content>(.*?)<\/content>/is', $entry, $content_match)) {
                    $content .= ' ' . strip_tags($content_match[1]);
                }
            }
        }
    }
    
    return $content;
}

// Extract articles from RSS content
function extract_articles($rss_content, $feed_name) {
    $articles = [];
    
    // Remove CDATA sections and decode entities
    $rss_content = preg_replace('/<!\[CDATA\[(.*?)\]\]>/is', '$1', $rss_content);
    $rss_content = html_entity_decode($rss_content);
    
    // Extract items
    if (preg_match_all('/<item>(.*?)<\/item>/is', $rss_content, $item_matches)) {
        foreach ($item_matches[1] as $item) {
            $article = [
                'title' => '',
                'link' => '',
                'description' => '',
                'feed' => $feed_name
            ];
            
            // Extract title
            if (preg_match('/<title>(.*?)<\/title>/is', $item, $title_match)) {
                $article['title'] = strip_tags($title_match[1]);
            }
            
            // Extract link
            if (preg_match('/<link>(.*?)<\/link>/is', $item, $link_match)) {
                $article['link'] = strip_tags($link_match[1]);
            }
            
            // Extract description
            if (preg_match('/<description>(.*?)<\/description>/is', $item, $desc_match)) {
                $article['description'] = strip_tags($desc_match[1]);
            }
            
            $articles[] = $article;
        }
    } else {
        // Try Atom format
        if (preg_match_all('/<entry>(.*?)<\/entry>/is', $rss_content, $entry_matches)) {
            foreach ($entry_matches[1] as $entry) {
                $article = [
                    'title' => '',
                    'link' => '',
                    'description' => '',
                    'feed' => $feed_name
                ];
                
                // Extract title
                if (preg_match('/<title>(.*?)<\/title>/is', $entry, $title_match)) {
                    $article['title'] = strip_tags($title_match[1]);
                }
                
                // Extract link
                if (preg_match('/<link.*?href="(.*?)".*?>/is', $entry, $link_match)) {
                    $article['link'] = $link_match[1];
                }
                
                // Extract summary
                if (preg_match('/<summary>(.*?)<\/summary>/is', $entry, $summary_match)) {
                    $article['description'] = strip_tags($summary_match[1]);
                }
                
                $articles[] = $article;
            }
        }
    }
    
    return $articles;
}

// Process text and count words
function count_words($text, $stopwords) {
    if (empty($text)) return [];
    
    // Convert to lowercase
    $text = str_lower($text);
    
    // Remove punctuation and numbers
    $text = preg_replace('/[^a-z\s]/', ' ', $text);
    
    // Split into words
    $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    
    // Count words, excluding stopwords
    $word_counts = [];
    foreach ($words as $word) {
        $word = trim($word);
        if (empty($word) || in_array($word, $stopwords) || strlen($word) < 2 || is_numeric($word)) {
            continue;
        }
        
        if (!isset($word_counts[$word])) {
            $word_counts[$word] = 0;
        }
        $word_counts[$word]++;
    }
    
    // Sort by count descending
    arsort($word_counts);
    return $word_counts;
}
?>
