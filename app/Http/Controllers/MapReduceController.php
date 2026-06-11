<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MapReduceController extends Controller
{
    private $workers = [
        'http://127.0.0.1:8002/api/map-worker',
        'http://127.0.0.1:8003/api/map-worker'
    ];

   
    public function masterProcess(Request $request)
    {
        
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        if (!$request->hasFile('file')) {
            return response()->json(['status' => 'error', 'message' => 'Please upload a valid file.'], 400);
        }

        $file = $request->file('file');
        $workerCount = count($this->workers);
        
      
        $workerChunks = array_fill(0, $workerCount, '');
        $totalWords = 0;
        $lineCounter = 0;

        
        $handle = fopen($file->getRealPath(), "r");
        if ($handle) {
            while (($line = fgets($handle)) !== false) {
               
                $cleanLine = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $line);
                $cleanLine = strtolower(trim($cleanLine));
                
                if (empty($cleanLine)) continue;

                // حساب عدد الكلمات بالسطر تقريبياً
                $wordsInLine = explode(' ', $cleanLine);
                $totalWords += count(array_filter($wordsInLine));

                // توزيع الأسطر بالتناوب (Round-Robin) على الـ Workers لتوفير الرام
                $workerIndex = $lineCounter % $workerCount;
                $workerChunks[$workerIndex] .= $cleanLine . ' ';
                
                $lineCounter++;
            }
            fclose($handle);
        }

        if ($totalWords === 0) {
            return response()->json(['status' => 'error', 'message' => 'The uploaded file contains no readable text.'], 400);
        }

        $promises = [];
        $currentPort = $request->getPort();

        logger("[MASTER ON PORT {$currentPort}] Streaming file: {$file->getClientOriginalName()}. Total Words: {$totalWords}");

        // 2. إرسال الأجزاء المخففة والمطهرة إلى الـ Workers بالتوازي
        foreach ($this->workers as $index => $workerUrl) {
            $subText = trim($workerChunks[$index]);
            if (!empty($subText)) {
                $promises[$workerUrl] = Http::async()->post($workerUrl, [
                    'text' => $subText
                ]);
            }
        }

        // تحرير مصفوفة الأجزاء فوراً لتفريغ الذاكرة للـ PHP
        unset($workerChunks);

        // انتظار انتهاء السيرفرات الفرعية
        $responses = \GuzzleHttp\Promise\Utils::unwrap($promises);

        $finalWordCount = [];
        $workerReport = []; 

        foreach ($responses as $url => $response) {
            if ($response->successful()) {
                $workerResult = $response->json('word_count');
                $workerPort = $response->json('port'); 

                $workerReport[] = [
                    'worker_endpoint' => $url,
                    'actual_responding_port' => $workerPort,
                    'local_map_result_count' => count($workerResult)
                ];

                // 3. مرحلة الـ Reduce (التجميع النهائي)
                foreach ($workerResult as $word => $count) {
                    if (isset($finalWordCount[$word])) {
                        $finalWordCount[$word] += $count;
                    } else {
                        $finalWordCount[$word] = $count;
                    }
                }
            }
        }

        // ترتيب النتائج تنازلياً وأخذ أعلى 100 كلمة تكراراً فقط لكي لا ينفجر المتصفح أو الـ Postman عند عرض النتيجة
        arsort($finalWordCount);
        $topFinalResult = array_slice($finalWordCount, 0, 100, true);

        return response()->json([
            'status' => 'success',
            'role' => 'Master Node (Coordinator)',
            'processed_file_name' => $file->getClientOriginalName(),
            'master_port' => $currentPort,
            'total_words_processed' => $totalWords,
            'distributed_execution_trace' => $workerReport, 
            'final_reduced_result_top_100' => $topFinalResult
        ]);
    }

   
    public function workerMap(Request $request)
    {
        // رفع حد الذاكرة للـ Workers أيضاً
        ini_set('memory_limit', '512M');
        
        $text = $request->input('text', '');
        $currentPort = $request->getPort();

        // حساب التكرارات مباشرة
        $words = array_filter(explode(' ', $text));
        $wordCount = array_count_values($words);

        return response()->json([
            'status' => 'success',
            'role' => 'Worker Node',
            'port' => $currentPort,
            'word_count' => $wordCount
        ]);
    }
}