<?php
/**
 * GEO-аудит: клиент 2ГИС (публичный API отзывов, тот же, что у веб-виджета 2ГИС).
 * Порт из AI Reviews, упрощён под лид-магнит: первые страницы + агрегаты.
 * Эндпоинт: GET https://public-api.reviews.2gis.com/2.0/branches/{id}/reviews
 */
namespace Geo;

class TwoGisClient
{
    const API_KEY    = '6e7e1929-4ea9-4a5d-8c05-d601860389bd'; // публичный ключ веб-виджета 2ГИС
    const BASE       = 'https://public-api.reviews.2gis.com/2.0/branches/%s/reviews';
    const PAGE_SIZE  = 50;
    const PAGE_PAUSE = 1;
    const MAX_PAGES  = 4; // для аудита хватает ~200 отзывов

    // ID филиала из ссылки 2gis.ru/<city>/firm/<id>.
    public static function extractOrgId($url)
    {
        if (preg_match('~/firm/(\d+)~', $url, $m)) return $m[1];
        if (preg_match('~(\d{8,})~', $url, $m)) return $m[1];
        return null;
    }

    public static function nameFromUrl($url) { return null; }

    public function fetchReviews($branchId, $limit = 150)
    {
        $collected = array();
        $rating = null; $reviewsCount = null; $total = null; $name = null;

        $url = sprintf(self::BASE, rawurlencode($branchId)) . '?' . http_build_query(array(
            'fields'        => 'meta.providers,meta.branch_rating,meta.branch_reviews_count,meta.total_count',
            'without_my_first_review' => 'false',
            'rated'         => 'true',
            'sort_by'       => 'date_edited',
            'key'           => self::API_KEY,
            'locale'        => 'ru_RU',
            'limit'         => self::PAGE_SIZE,
            'is_advertiser' => 'false',
        ));

        for ($page = 0; $page < self::MAX_PAGES && count($collected) < $limit; $page++) {
            $resp = $this->http($url);
            if ($resp === null) break;
            $data = json_decode($resp, true);
            if (!is_array($data)) break;

            if ($rating === null && isset($data['meta'])) {
                $meta = $data['meta'];
                $rating       = isset($meta['branch_rating']) ? (float)$meta['branch_rating'] : null;
                $reviewsCount = isset($meta['branch_reviews_count']) ? (int)$meta['branch_reviews_count'] : null;
                $total        = isset($meta['total_count']) ? (int)$meta['total_count'] : null;
            }

            $items = isset($data['reviews']) ? $data['reviews'] : array();
            if (empty($items)) break;
            foreach ($items as $r) {
                if ($name === null && !empty($r['official_answer']['org_name'])) {
                    $name = (string)$r['official_answer']['org_name'];
                }
                $collected[] = $this->normalize($r);
            }

            $next = isset($data['meta']['next_link']) ? $data['meta']['next_link'] : '';
            if (!$next || count($items) < self::PAGE_SIZE) break;
            $url = $next;
            sleep(self::PAGE_PAUSE);
        }

        return array(
            'total'         => $total !== null ? $total : count($collected),
            'rating'        => $rating,
            'ratings_count' => $reviewsCount,
            'review_count'  => $reviewsCount,
            'name'          => $name,
            'aspects'       => null,
            'reviews'       => $collected,
        );
    }

    private function normalize($r)
    {
        $reply = isset($r['official_answer']['text']) ? $r['official_answer']['text'] : null;
        if ($reply !== null && trim($reply) === '') $reply = null;

        $published = null;
        if (!empty($r['date_created'])) {
            $ts = strtotime($r['date_created']);
            if ($ts) $published = date('Y-m-d H:i:s', $ts);
        }
        $author = isset($r['user']['name']) ? $r['user']['name'] : null;
        if ($author === null || trim($author) === '') $author = 'Аноним';

        $photos = array();
        if (!empty($r['photos']) && is_array($r['photos'])) {
            foreach ($r['photos'] as $p) {
                $pu = isset($p['preview_urls']) ? $p['preview_urls'] : array();
                $thumb = isset($pu['320x']) ? $pu['320x'] : (isset($pu['url']) ? $pu['url'] : '');
                if ($thumb === '') continue;
                $photos[] = $thumb;
                if (count($photos) >= 8) break;
            }
        }

        return array(
            'author'       => $author,
            'rating'       => isset($r['rating']) ? (int)round($r['rating']) : null,
            'text'         => trim((string)(isset($r['text']) ? $r['text'] : '')),
            'org_reply'    => $reply !== null ? true : false,
            'published_at' => $published,
            'photos'       => $photos,
            'name'         => isset($r['official_answer']['org_name']) ? (string)$r['official_answer']['org_name'] : null,
        );
    }

    private function http($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_ENCODING       => 'gzip, deflate',
            CURLOPT_HTTPHEADER     => array('User-Agent: Mozilla/5.0', 'Accept: application/json'),
            CURLOPT_TIMEOUT        => 25,
        ));
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        if ($body === false || $code >= 400) return null;
        return (string)$body;
    }
}
