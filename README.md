# Distributed MapReduce Text Processing Engine

## 📌 Project Overview
This project implements a decentralized, high-performance **Distributed MapReduce Engine** using **Laravel 11**. 

The architecture models Google’s proprietary MapReduce framework to process large text strings by splitting workloads and executing them concurrently across a multi-node compute cluster. The cluster consists of:
1. **Master Node (Coordinator - Port 8001):** Receives the client request, partitions the input data, delegates computation chunks asynchronously to working nodes, and reduces the sub-results into a single output.
2. **Worker Nodes (Processors - Ports 8002 & 8003):** Execute the parallelized `Map` phase independently on their assigned text slices.

---

## 🚀 Architectural Mechanics

### 1. Data Splitting & Asynchronous Mapping
The Master Node breaks incoming text strings into logical array components. Based on the number of registered Worker Endpoints, it groups the chunks evenly and fires **Asynchronous (Non-blocking) HTTP Promises** to all available Workers simultaneously. This ensures true computational parallelism.

### 2. Map Phase (Isolated Compilation)
Each Worker Node processes its text segment locally in an isolated context. It normalizes the string, strips extraneous characters, builds a localized key-value histogram of word occurrences, and returns the compiled payload back to the Master alongside structural tracking identifiers (e.g., node port).

### 3. Reduce Phase (Global Aggregation)
Once all asynchronous worker promises resolve (`GuzzleHttp\Promise\Utils::unwrap`), the Master Node steps into the Coordinator role. It loops over the isolated map traces and safely reduces (merges) the word counters to generate the final unified analytics response.

---

## ⚙️ Step-by-Step Code Configuration

### Step 1: Initialize API Routes (`routes/api.php`)
```php
<?php

use App\Http\Controllers\MapReduceController;
use Illuminate\Support\Facades\Route;

// Master coordinator ingestion pipeline
Route::post('/process-text', [MapReduceController::class, 'masterProcess']);

// Worker processing endpoint
Route::post('/map-worker', [MapReduceController::class, 'workerMap']);