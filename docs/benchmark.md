# Benchmark

RoadRunner `3.6.0` served an authenticated Yii orders page on 30 December 2026, 23:50–31 December 2026, 01:00 (Chile,
UTC−3). A client on the same machine sent 19, 48 or 120 requests/s. The test measured latency and resource use at those
fixed rates. Maximum throughput remains unknown.

## Results

Across 46 admitted runs, the current releases handled 44,310 requests and the previous releases handled 41,280. All
85,590 responses passed validation. Every response arrived within its 30-second window.

The [window CSV](benchmark-windows.csv) lists every admitted run with its UTC start time, release versions, counts,
latencies and resource measurements. We calculated the median of each metric across runs. The latency and resource
tables include all admitted runs. The comparisons use only complete pairs.

### Latency

Times are in milliseconds from the scheduled send to the response callback, including any delay in the local client. We
used the nearest rank within each run. The p95 range shows the lowest and highest run p95. Completed/s counts valid
responses that arrived before the 30-second cutoff, divided by the total measured seconds for that row.

#### Current releases of the adapter (`0.7.0`) and PSR Bridge (`0.7.0`)

| Target/s | Yii          | Runs | Completed/s |  p50 |      p95 (range) |  p99 |
| -------: | ------------ | ---: | ----------: | ---: | ---------------: | ---: |
|       19 | `2.0.56`     |    3 |      19.000 | 2.81 | 4.24 (4.02–4.36) | 4.93 |
|       19 | `22.0.x-dev` |    4 |      19.000 | 2.76 | 4.22 (4.08–4.42) | 4.69 |
|       48 | `2.0.56`     |    4 |      48.000 | 2.49 | 2.88 (2.84–2.89) | 3.76 |
|       48 | `22.0.x-dev` |    4 |      48.000 | 2.49 | 2.87 (2.76–2.87) | 3.64 |
|      120 | `2.0.56`     |    4 |     120.000 | 2.30 | 2.48 (2.45–2.53) | 4.12 |
|      120 | `22.0.x-dev` |    4 |     120.000 | 2.31 | 2.47 (2.44–2.56) | 4.10 |

#### Previous releases of the adapter (`0.6.3`) and PSR Bridge (`0.6.2`)

| Target/s | Yii          | Runs | Completed/s |  p50 |      p95 (range) |  p99 |
| -------: | ------------ | ---: | ----------: | ---: | ---------------: | ---: |
|       19 | `2.0.56`     |    4 |      19.000 | 2.77 | 4.11 (3.90–4.29) | 4.90 |
|       19 | `22.0.x-dev` |    4 |      19.000 | 2.78 | 4.15 (4.05–4.27) | 4.82 |
|       48 | `2.0.56`     |    4 |      48.000 | 2.51 | 2.97 (2.87–3.01) | 4.23 |
|       48 | `22.0.x-dev` |    4 |      48.000 | 2.49 | 2.88 (2.87–2.92) | 3.75 |
|      120 | `2.0.56`     |    3 |     120.000 | 2.31 | 2.47 (2.45–2.49) | 3.63 |
|      120 | `22.0.x-dev` |    4 |     120.000 | 2.31 | 2.46 (2.44–2.54) | 3.96 |

The CSV also reports latency from actual dispatch (`observed_*`) and the gap between scheduled and actual dispatch
(`lag_*`). The largest p99 dispatch lag was 0.380 ms. The longest individual delay was 5.398 ms.

### CPU and memory

Server, PostgreSQL and Valkey show microseconds of CPU time per validated response. Server includes RoadRunner and PHP.
PSS divides shared memory among processes. RSS counts each shared page in every process that maps it. Both figures cover
the server and use MiB. The last two columns show millions of user-mode cycles and instructions per response for the
same processes. The CSV includes memory and counters for the other services and the client.

#### Current releases, CPU and memory

| Target/s | Yii          | Server | PostgreSQL | Valkey |     PSS / RSS | Cycles (M) | Instr. (M) |
| -------: | ------------ | -----: | ---------: | -----: | ------------: | ---------: | ---------: |
|       19 | `2.0.56`     |   1793 |        620 |    294 | 154.8 / 188.3 |       4.27 |       3.21 |
|       19 | `22.0.x-dev` |   1753 |        610 |    288 | 154.9 / 186.9 |       4.15 |       3.24 |
|       48 | `2.0.56`     |   1703 |        506 |    223 | 155.6 / 187.5 |       4.00 |       3.93 |
|       48 | `22.0.x-dev` |   1706 |        505 |    221 | 155.6 / 187.0 |       4.00 |       3.93 |
|      120 | `2.0.56`     |   1559 |        442 |    203 | 156.3 / 190.1 |       3.62 |       3.58 |
|      120 | `22.0.x-dev` |   1553 |        443 |    205 | 156.1 / 189.9 |       3.61 |       3.55 |

#### Previous releases, CPU and memory

| Target/s | Yii          | Server | PostgreSQL | Valkey |     PSS / RSS | Cycles (M) | Instr. (M) |
| -------: | ------------ | -----: | ---------: | -----: | ------------: | ---------: | ---------: |
|       19 | `2.0.56`     |   1765 |        609 |    289 | 154.9 / 188.7 |       4.18 |       3.27 |
|       19 | `22.0.x-dev` |   1771 |        612 |    290 | 154.6 / 188.0 |       4.20 |       3.26 |
|       48 | `2.0.56`     |   1723 |        509 |    226 | 155.3 / 187.8 |       4.06 |       3.93 |
|       48 | `22.0.x-dev` |   1707 |        506 |    220 | 155.5 / 188.4 |       4.00 |       3.93 |
|      120 | `2.0.56`     |   1574 |        448 |    202 | 155.8 / 190.0 |       3.67 |       3.65 |
|      120 | `22.0.x-dev` |   1544 |        442 |    203 | 155.3 / 189.6 |       3.58 |       3.51 |

### Release comparison

We ran adapter `0.7.0` with PSR Bridge `0.7.0` and adapter `0.6.3` with PSR Bridge `0.6.2` in the same session. All
other installed packages matched within each Yii version. The adapter and PSR Bridge changed together, so the results
cannot isolate either package's contribution.

We matched runs by Yii version, mode, rate and block. Each change is the median of `100 × (current / previous − 1)` over
those pairs. Negative values mean lower latency, less CPU time or fewer instructions. The CPU range spans the individual
paired changes.

| Target/s | Yii          | Pairs | Δ p50 | Δ p95 |  Δ p99 |          Δ CPU (range) | Δ instructions |
| -------: | ------------ | ----: | ----: | ----: | -----: | ---------------------: | -------------: |
|       19 | `2.0.56`     |     3 | +1.4% | -1.3% |   0.0% | +1.9% (-0.3% to +2.7%) |          -1.8% |
|       19 | `22.0.x-dev` |     4 | -1.2% | +0.3% |  -2.8% | -1.6% (-3.8% to +2.2%) |          -0.8% |
|       48 | `2.0.56`     |     4 | -0.5% | -2.8% |  -4.8% | -0.9% (-2.7% to +0.2%) |           0.0% |
|       48 | `22.0.x-dev` |     4 | -0.2% | -1.1% |  -1.7% | -0.2% (-0.5% to +0.1%) |          -0.2% |
|      120 | `2.0.56`     |     3 | -0.2% | -0.1% | +12.6% | -1.9% (-4.2% to -0.2%) |          -4.1% |
|      120 | `22.0.x-dev` |     4 | -0.1% | +0.2% |  +1.2% | +0.1% (-0.3% to +2.4%) |          -0.1% |

In worker mode, the current releases used less server CPU time in 14 of 22 comparisons and had a lower p95 in 13 of 22.
The largest median p99 increase occurred on Yii `2.0.56` at 120 requests/s (+12.6%).

## What the application does

Each `GET /orders?page=2` restores the signed-in user, checks access and loads 20 orders with customer names. The
controller adds the amounts and increments a session counter. A Yii view renders escaped names, the table, the total, a
page link and a form with a CSRF token.

For user 1, both `:id` and `:uid` are `1`. Page 2 contains orders 780 through 761 in descending order, totaling
2,121,170 cents.

```sql
SELECT id, display_name
FROM bench_users
WHERE id = :id;

SELECT o.id, o.reference, o.total_cents, c.name AS customer
FROM bench_orders o
JOIN bench_customers c ON c.id = o.customer_id
WHERE o.user_id = :uid
ORDER BY o.id DESC
LIMIT 20 OFFSET 20;
```

During separate functional checks, PostgreSQL's `pg_stat_statements` recorded one call to each query for the page. The
first returned one row and the second returned 20. SQL tracing was off during timing.

### Data and state

Each deployment started with a fresh PostgreSQL database. We seeded the tables with `generate_series` starting at ID 1.
The formulas below determine every row.

| Table             |    Rows | Values for ID `i`                                                                               |
| ----------------- | ------: | ----------------------------------------------------------------------------------------------- |
| `bench_users`     |     256 | `Team {i} & <Co>`                                                                               |
| `bench_customers` |  20,000 | `Café {i} & <North>`                                                                            |
| `bench_orders`    | 204,800 | 800 orders per user, `user_id = 1 + floor((i - 1) / 800)`, `customer_id = 1 + (37 * i) % 20000` |

An order reference is `ORD-` followed by the eight-digit, zero-padded ID. Each amount is
`total_cents = 500 + (137 * i) % 250000`. The seed created indexes on `(user_id, id DESC)` and `(customer_id)`, then ran
`ANALYZE` on all three tables.

PostgreSQL `18.7` used a 512 MiB tmpfs data directory, 96 MiB of shared buffers, `max_connections=40`,
`max_parallel_workers_per_gather=0` and `jit=off`. We kept `fsync`, synchronous commit and full-page writes on.

Valkey `9.1.2` stored sessions in database 0 and Yii cache entries in database 1 through Predis `2.4.1`. It used
`noeviction`, a 128 MiB limit and no persistence. The session handler used a 1,440-second lifetime, a 15-second
exclusive lease and a three-second acquisition timeout. Yii used strict session IDs, HttpOnly cookies and
`SameSite=Lax`. The bridge sent cookies with native PHP cookie emission off. Schema caching was enabled. Every orders
request ran the queries. A separate route exercised cache misses and hits.

## Software

| Component                     | Version      | Revision                                                                                                                                                                                                                       |
| ----------------------------- | ------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Yii                           | `2.0.56`     | [`01d2550b0f`](https://github.com/yiisoft/yii2/commit/01d2550b0fd1b8e3d63711bbeaead3994cef90a3) (source), [`be7a5f214c`](https://github.com/yiisoft/yii2-framework/commit/be7a5f214cd932e5fb6269f745dd38459c6e9665) (Composer) |
| Yii                           | `22.0.x-dev` | [`08aae928b0`](https://github.com/yiisoft/yii2/commit/08aae928b0b6642db1d2a70c2dc705289b447cde) (framework directory)                                                                                                          |
| `yii2-extensions/road-runner` | `0.7.0`      | [`94c372d3a1`](https://github.com/yii2-extensions/road-runner/commit/94c372d3a17c87722ccc8775f23515c27c54dfc3)                                                                                                                 |
| `yii2-extensions/psr-bridge`  | `0.7.0`      | [`06f97906d8`](https://github.com/yii2-extensions/psr-bridge/commit/06f97906d8e3fe021a94c426ef616aa1533ea708)                                                                                                                  |
| `yii2-extensions/road-runner` | `0.6.3`      | [`4fb96eabe6`](https://github.com/yii2-extensions/road-runner/commit/4fb96eabe6e1ddcd4ad30d3f0b75301bbfcd4313)                                                                                                                 |
| `yii2-extensions/psr-bridge`  | `0.6.2`      | [`d93c531f1a`](https://github.com/yii2-extensions/psr-bridge/commit/d93c531f1ab64e9e679ab2b90a782b2a7e195ac2)                                                                                                                  |
| `httpsoft/http-message`       | `1.1.6`      | [`f6c88e2189`](https://github.com/httpsoft/http-message/commit/f6c88e2189b9f75f10dfaeb0a85c56ea04a53c19)                                                                                                                       |
| `spiral/roadrunner-http`      | `v4.2.3`     | [`342b518ff1`](https://github.com/roadrunner-php/http/commit/342b518ff1204c1ddf093af1b399dfaf030190b4)                                                                                                                         |
| `roadrunner/worker`           | `v3.8.2`     | [`35fcf09b55`](https://github.com/roadrunner-php/worker/commit/35fcf09b55de68954e03dc727b710b963db9517d)                                                                                                                       |
| `roadrunner/goridge`          | `4.6.0`      | [`887bd3a6f8`](https://github.com/roadrunner-php/goridge/commit/887bd3a6f89a0b95252db608856d33d7a1284406)                                                                                                                      |

We used the same PHP `8.5.14` NTS production image for both Yii versions and both release pairs. The application ran on
Debian Trixie with `YII_ENV=prod` and `YII_DEBUG=false`. PHP used a 256 MiB memory limit and 256 MiB of OPcache, with
JIT and timestamp validation off. The application, PostgreSQL and Valkey images were pinned by digest.

```text
ghcr.io/yii2-extensions/road-runner@sha256:37606ca385af6e3b74543b76cc2026eecc690a7488e38b8625988edde3b98b87
postgres@sha256:5bf055c7e002b432aea71501b03b09c53097f68e4456a87529efb48637fae579
valkey/valkey@sha256:48332870af354a799964c0012ae1194a0bf2bf894eb508f945810596dc2d8d11
```

### Server configuration

The image ships RoadRunner `3.5.0`. For every run we mounted the
[official Linux amd64 binary](https://github.com/roadrunner-server/roadrunner/releases/tag/v3.6.0) of RoadRunner `3.6.0`
read-only at `/usr/local/bin/rr`. We checked the release archive against its published digest and verified the
executable in each deployment. The executable's SHA-256 was
`e5f6a8db7429d23dae079fc8eb97623e96501d0c3b22bf8a7f2877a6ce48d140`.

RoadRunner served HTTP through a pool of two PHP CLI workers with `GOMAXPROCS=2`, a pipe relay, access logging and the
static middleware enabled. The load test used identity encoding with no compression middleware. The worker entry point
ran `php public/index.php`. Each worker reused the Yii application, passed the incoming PSR-7 request to `handle()`,
sent the response and called `finalize()`. PSR Bridge kept the database and cache components between requests. The
adapter supports worker mode only.

We set `http.pool.debug=false`, `http.pool.num_workers=2` and `http.pool.max_jobs=1000`.
[RoadRunner's worker pool](https://github.com/roadrunner-server/pool/blob/v2.1.1/worker/options.go#L8-L33) adds a random
whole percentage from 0 through 14 to the configured limit. Workers can therefore recycle after 1,000 to 1,140 requests
in steps of ten. The lifecycle check verified those boundaries and each replacement. Timings include any restarts during
a run.

## Host and load generator

A Ryzen 5 5600X with six cores, twelve logical CPUs and 15.5 GiB of usable RAM ran Omarchy Linux `7.3.11-2-omarchy` and
Docker `29.10.2` with cgroup v2. The assigned CPUs used `amd-pstate-epp` with the `powersave` governor and boost off.
SMT siblings remained available to the desktop.

| Process            | Logical CPUs | Memory limit |
| ------------------ | ------------ | -----------: |
| RoadRunner and PHP | 2, 3         |    1,536 MiB |
| PostgreSQL         | 1            |      768 MiB |
| Valkey             | 0            |      256 MiB |
| Load generator     | 4, 5         |         Host |
| Observer           | 0            |         Host |

Service containers had a limit of 384 tasks and no swap. The observer ran PHP `8.5.13` CLI. We paused optional desktop
workloads, checked for competing jobs and required 30 consecutive quiet seconds before starting the series.

### Request schedule

The [wrkx client](https://github.com/devhands-io/wrkx/tree/bec57539360771bedc2fc63a48e3746f1b7a9975) used eight threads
and eight persistent HTTP/1.1 connections to loopback, identity encoding and a five-second timeout. For each run we
signed in through the form with 96 accounts, kept separate cookies, checked the accounts six at a time and waited for
three quiet seconds.

The Lua script scheduled request `i`, starting at zero, for `floor(i × 1,000,000 / rate)` microseconds after the start
on a monotonic clock. It selected user `1 + i % 96` and allowed one request in flight per connection. We sent 16 seconds
of warmup traffic at the target rate and added 250 ms to every subsequent scheduled time. We then measured for 30
seconds. The 19, 48 and 120 requests/s runs scheduled 570, 1,440 and 3,600 measured requests respectively.

The runner supplied the loopback URL, request rate and Lua environment. It set the client time limit (`duration`) to 55
seconds for a measured run and 28 seconds for a pilot. The Lua script stopped sending once it reached the scheduled
request count.

```sh
taskset -c 4,5 ./wrk -t 8 -c 8 -a 4,5,4,5,4,5,4,5 -d "${duration}s" -R "$rate" --timeout 5s -U -s orders.lua "$url/orders?page=2"
```

The wrkx executable's SHA-256 was `c50eda2b9620f670af3980bdd852ad07650bc06b62c0d233459b60f21a0d0e1d`. The application
fixture and Lua driver are private. To generate equivalent traffic, you would also need to implement the page, session
handling and scheduling rules above.

### Order and pairing

One deployment ran at a time. For Yii `2.0.56`, A uses the current pair and B the previous pair. For Yii `22.0.x-dev`, C
and D follow the same order. The middle rate used the reverse order.

| Block | Rates in order (requests/s) | First and third rates | Middle rate |
| ----: | --------------------------- | --------------------- | ----------- |
|     1 | 48, 19, 120                 | A B D C               | C D B A     |
|     2 | 120, 19, 48                 | C D B A               | A B D C     |
|     3 | 19, 48, 120                 | B A C D               | D C A B     |
|     4 | 120, 48, 19                 | D C A B               | B A C D     |

## Validation

Each case passed 57 HTTP checks. We verified the loaded code, PHP settings and two simultaneous executors. Six requests
sharing one session raised its counter from 1 to 7 without a lost update. Six independent sessions kept separate state.
We also sent 2,112 requests to the orders page per case to check how often Yii started.

At each rate, the client rejected ten deliberately incorrect responses. A separate static endpoint served 3,420
responses of 128 KiB at 180 requests/s to check client capacity.

We discarded the first lifecycle check before timing. It assumed exactly 1,000 requests per worker. The two workers
handled 1,050 and 1,100. After checking the server source, we repeated the check with the thresholds from that code.
Each of the 12 qualifying pilots used a full warmup and three seconds of traffic. We repeated one pilot after excluding
it for host swap activity. Setup, checks, pilots and warmups are outside the results. We admitted 46 of 63 measured
attempts. Two of the 48 planned windows had no valid attempt. We compared only complete pairs. A separate deployment
stopped before warmup while the host indexed files. It sent no requests to the orders page. We restarted it after 30
consecutive quiet seconds.

### Excluded attempts

We excluded the following 17 attempts from the results and the CSV. All 43,470 responses to measured requests in these
attempts passed the HTTP status and body checks. A slow response can delay the next send on the same connection. The
cadence rule can therefore exclude runs with long pauses, even if every response is correct.

| Block | Target/s | Yii          | Adapter | Attempt | Reason                                                                                             |
| ----: | -------: | ------------ | ------- | ------- | -------------------------------------------------------------------------------------------------- |
|     1 |      120 | `2.0.56`     | `0.7.0` | First   | 52.062 ms send delay during measurement. The preceding response on that connection took 118.580 ms |
|     1 |      120 | `22.0.x-dev` | `0.6.3` | First   | 54.218 ms send delay during warmup. The preceding response on that connection took 120.743 ms      |
|     2 |      120 | `22.0.x-dev` | `0.7.0` | First   | 595 pages swapped in, 3,080 out                                                                    |
|     2 |      120 | `2.0.56`     | `0.6.3` | First   | Incomplete performance counters                                                                    |
|     2 |       19 | `2.0.56`     | `0.7.0` | First   | 6,918 pages swapped in, 299 out                                                                    |
|     2 |       48 | `22.0.x-dev` | `0.7.0` | First   | 11,383 pages swapped in, 0 out                                                                     |
|     2 |       48 | `22.0.x-dev` | `0.6.3` | First   | 7,278 pages swapped in, 0 out                                                                      |
|     3 |       48 | `22.0.x-dev` | `0.6.3` | First   | 4,576 pages swapped in, 0 out                                                                      |
|     3 |      120 | `2.0.56`     | `0.6.3` | First   | 11,239 pages swapped in, 4,371 out                                                                 |
|     3 |      120 | `2.0.56`     | `0.6.3` | Repeat  | 52.124 ms send delay during warmup. The preceding response on that connection took 118.644 ms      |
|     3 |      120 | `2.0.56`     | `0.7.0` | First   | 134 pages swapped in, 10,470 out                                                                   |
|     3 |      120 | `22.0.x-dev` | `0.7.0` | First   | 52.462 ms send delay during warmup. The preceding response on that connection took 118.945 ms      |
|     3 |      120 | `22.0.x-dev` | `0.6.3` | First   | 12,789 pages swapped in, 7,128 out                                                                 |
|     4 |      120 | `2.0.56`     | `0.7.0` | First   | 54 pages swapped in, 7,755 out                                                                     |
|     4 |       48 | `22.0.x-dev` | `0.7.0` | First   | 92 pages swapped in, 3,848 out                                                                     |
|     4 |       19 | `2.0.56`     | `0.7.0` | First   | 5,355 pages swapped in, 2,243 out                                                                  |
|     4 |       19 | `2.0.56`     | `0.7.0` | Repeat  | 6 pages swapped in, 1,764 out                                                                      |

### Which runs counted

- All eight client threads had to calibrate. Every request needed a valid HTTP 200 response with the expected user,
  visit count, page, rows, total and form. After the run we checked all 96 counters and confirmed that a guest still had
  no access. The session store had to show no evictions or outstanding leases.
- Transport errors, overlapping requests for one session, unfinished warmup traffic and a growing backlog invalidated a
  run. Each server event had to fit a client request interval.
- Dispatch lag had to stay below one request interval, with p99 at most 2 ms. Adjacent sends had to be at least a
  quarter interval apart. The clock drift limit was 10 ms.
- We rejected background activity above 0.85 CPU cores, temperature at or above 83 °C, client CPU use at or above 80% on
  either assigned CPU, throttling and out-of-memory events. Limits were 4,096 pages swapped in, 1,024 swapped out and
  200 ms of I/O pressure per second.
- We allowed one fresh deployment after an isolated timing or telemetry failure if the responses and final session
  checks passed. Slow valid runs stayed in the sample.

## Measurement limits

CPU time includes kernel work. We read `cpu.stat` deltas from the start of the measured interval through the cutoff, any
remaining responses and a 50 ms closing delay. The server and PHP shared a cgroup, so their individual CPU costs cannot
be separated. For each service we summed memory across processes once per second and took the median. Each service
needed at least 24 of 30 readings.

Linux `perf stat` counted user-mode cycles and instructions as a group on the initial processes and their descendants.
Counters had to start within 5 ms of the boundary and run at least 99% of the time. All counters reported full
scheduling coverage. Each request wrote a short lifecycle record to a memory-backed file. The CSV column
`server_limit_reached` counts worker generations whose request counts matched a possible recycling threshold, including
setup and warmup. A worker still active at the cutoff may also be at one of these counts.

These are short local runs on warm data. At 19 requests/s, only five observations fall above the p99 rank in a run.
Treat small differences with care. The client shares the machine with the server, and these runs use plain HTTP over
loopback. Network distance, TLS, storage and connection reuse can all affect latency and CPU time.

[Back to documentation](../README.md#documentation)
