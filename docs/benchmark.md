# Benchmark

On 29 December 2026 we timed `GET /orders?page=2` in FrankenPHP classic and worker modes. We sent requests at three
fixed rates. The results describe this page on one desktop. We did not measure maximum throughput.

## Results

Classic mode and each worker release handled 44,880 requests across 24 runs. All 134,640 responses passed validation.
The totals exclude setup and warmup. We recorded the timed runs between 13:06 and 14:17 in Santiago (UTC−3).

### Latency

The first two tables compare classic mode with workers running version `0.7.0` of both the adapter and PSR Bridge. Times
are in **milliseconds**. Each percentile is the median of that percentile across runs. The p95 range shows the lowest
and highest run. Completed/s counts validated responses received within 30 seconds, averaged over the runs.

| Target/s | Yii          | Mode    | Runs | Completed/s |  p50 |         p95 (range) |   p99 |
| -------: | ------------ | ------- | ---: | ----------: | ---: | ------------------: | ----: |
|       19 | `2.0.56`     | Classic |    4 |      19.000 | 9.40 | 11.65 (11.61–11.66) | 11.88 |
|       19 | `2.0.56`     | Worker  |    4 |      19.000 | 3.65 |    3.92 (3.90–3.94) |  4.10 |
|       19 | `22.0.x-dev` | Classic |    4 |      19.000 | 9.28 | 11.56 (11.43–11.68) | 11.81 |
|       19 | `22.0.x-dev` | Worker  |    4 |      19.000 | 3.68 |    3.95 (3.92–3.95) |  4.31 |
|       48 | `2.0.56`     | Classic |    4 |      48.000 | 9.08 |    9.46 (9.37–9.65) | 10.13 |
|       48 | `2.0.56`     | Worker  |    4 |      48.000 | 2.33 |    2.59 (2.54–2.63) |  3.47 |
|       48 | `22.0.x-dev` | Classic |    4 |      48.000 | 9.03 |    9.43 (9.31–9.46) | 10.09 |
|       48 | `22.0.x-dev` | Worker  |    4 |      48.000 | 2.33 |    2.59 (2.57–2.59) |  3.49 |
|      120 | `2.0.56`     | Classic |    4 |     119.967 | 9.34 | 10.37 (10.18–10.46) | 11.34 |
|      120 | `2.0.56`     | Worker  |    4 |     120.000 | 2.08 |    2.19 (2.18–2.19) |  3.19 |
|      120 | `22.0.x-dev` | Classic |    4 |     119.967 | 8.75 | 10.18 (10.02–10.40) | 11.14 |
|      120 | `22.0.x-dev` | Worker  |    4 |     120.000 | 2.09 |    2.25 (2.20–2.35) |  3.41 |

Latency includes the time between the scheduled arrival and the client's response callback. A late response still counts
toward latency and CPU per response. Eight responses finished after the cutoff, one per classic run at 120 requests/s.
The longest delay was 1.626 ms. The [per-run CSV](benchmark-windows.csv) also includes latency from actual dispatch,
dispatch lag and the time after the cutoff needed to receive the final response. The test application and raw traces
remain local.

### CPU and memory

CPU time is in **microseconds per completed response**. The server column covers Caddy, FrankenPHP and Yii together. PSS
divides shared pages among processes. RSS counts them in full for each process. Both are in MiB. The last two columns
give millions of user-mode cycles and instructions per response on the server. Each value is the median of four runs.

| Target/s | Yii          | Mode    | Server | Postgres | Valkey |     PSS / RSS | Cycles (M) | Instr. (M) |
| -------: | ------------ | ------- | -----: | -------: | -----: | ------------: | ---------: | ---------: |
|       19 | `2.0.56`     | Classic |   5587 |     4993 |    379 | 121.8 / 125.0 |      16.14 |      31.68 |
|       19 | `2.0.56`     | Worker  |   2112 |      726 |    365 | 126.7 / 129.9 |       4.70 |       2.27 |
|       19 | `22.0.x-dev` | Classic |   5483 |     4951 |    371 | 121.5 / 124.7 |      15.79 |      31.36 |
|       19 | `22.0.x-dev` | Worker  |   2120 |      729 |    368 | 126.9 / 130.1 |       4.74 |       2.27 |
|       48 | `2.0.56`     | Classic |   5209 |     4602 |    295 | 121.5 / 124.6 |      15.16 |      31.70 |
|       48 | `2.0.56`     | Worker  |   1396 |      506 |    220 | 127.0 / 130.3 |       2.81 |       2.21 |
|       48 | `22.0.x-dev` | Classic |   5158 |     4603 |    292 | 121.1 / 124.3 |      15.00 |      31.38 |
|       48 | `22.0.x-dev` | Worker  |   1397 |      504 |    219 | 127.4 / 130.6 |       2.80 |       2.21 |
|      120 | `2.0.56`     | Classic |   4981 |     4475 |    267 | 122.6 / 125.8 |      15.12 |      31.58 |
|      120 | `2.0.56`     | Worker  |   1321 |      431 |    196 | 129.0 / 132.2 |       2.66 |       2.19 |
|      120 | `22.0.x-dev` | Classic |   4864 |     4456 |    265 | 123.7 / 126.9 |      14.90 |      31.30 |
|      120 | `22.0.x-dev` | Worker  |   1325 |      430 |    195 | 128.3 / 131.5 |       2.67 |       2.20 |

Across all 24 pairs, the `0.7.0` workers had lower median latency and used less server CPU per response than classic
mode. Server PSS was higher for workers in every pair. The workers reused a database connection, while classic mode
opened a connection for each request.

### Worker releases

We paired the `0.6.2` and `0.7.0` workers by Yii version, rate and block. The adapter and the bridge changed together,
so the results describe the pair. The two p50 columns are in milliseconds. CPU and instructions refer to the server. For
each change we took the median of `100 × (0.7.0 / 0.6.2 − 1)` across pairs. Negative values mean less time or fewer
instructions.

| Target/s | Yii          | Pairs | `0.6.2` p50 | `0.7.0` p50 | Δ p50 | Δ p95 | Δ CPU | Δ instructions |
| -------: | ------------ | ----: | ----------: | ----------: | ----: | ----: | ----: | -------------: |
|       19 | `2.0.56`     |     4 |        3.65 |        3.65 |  0.0% | +0.2% | +0.6% |          -0.1% |
|       19 | `22.0.x-dev` |     4 |        3.64 |        3.68 | +1.1% | +0.7% | +0.6% |          -0.1% |
|       48 | `2.0.56`     |     4 |        2.33 |        2.33 | +0.1% | -0.6% | -0.1% |          +0.1% |
|       48 | `22.0.x-dev` |     4 |        2.32 |        2.33 | +0.2% |  0.0% | -0.3% |          -0.4% |
|      120 | `2.0.56`     |     4 |        2.09 |        2.08 | -0.1% | -0.7% | -0.2% |          -0.1% |
|      120 | `22.0.x-dev` |     4 |        2.08 |        2.09 | +0.1% | -0.4% | +0.2% |          +0.1% |

Of the 24 pairs, `0.7.0` had a lower p50 in 9, a lower p95 in 14 and lower server CPU time in 10. Neither release was
consistently faster.

## What the application does

Yii checks access, restores the signed-in user and loads 20 orders with customer names. The controller totals the
amounts and increments the session's visit count. A Yii view renders the table, escaped names, a page link and a form
with a CSRF token.

We used parameterized Yii database commands for both queries. For user 1, `:id` and `:uid` are both `1`. Page 2 contains
orders 780 through 761 in descending order, totaling 2,121,170 cents.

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

For every case, PostgreSQL's `pg_stat_statements` confirmed one call to each query, returning one row and 20 rows
respectively. This check ran separately with SQL instrumentation enabled.

### Data and state

Each deployment used a fresh database. PostgreSQL's `generate_series` produced the same rows every time.

| Table             |    Rows | Values for primary key `i` starting at 1                                                        |
| ----------------- | ------: | ----------------------------------------------------------------------------------------------- |
| `bench_users`     |     256 | `Team {i} & <Co>`                                                                               |
| `bench_customers` |  20,000 | `Café {i} & <North>`                                                                            |
| `bench_orders`    | 204,800 | 800 orders per user, `user_id = 1 + floor((i - 1) / 800)`, `customer_id = 1 + (37 * i) % 20000` |

Each order has a unique `ORD-` reference followed by the eight-digit, zero-padded ID, and
`total_cents = 500 + (137 * i) % 250000`. The seed indexed `(user_id, id DESC)` and `(customer_id)`, then ran `ANALYZE`
on all three tables.

PostgreSQL `18.7` used 96 MiB of shared buffers, a 40-connection limit and a 512 MiB tmpfs data directory. We set
`max_parallel_workers_per_gather=0` and `jit=off`. `fsync`, synchronous commit and full-page writes were on.

Valkey `9.1.2` stored sessions in database 0 and Yii cache entries in database 1 through Predis `2.4.1`. Both modes used
the same session handler with a 1,440-second lifetime, a 15-second exclusive lease and a three-second acquisition
timeout. The store used a 128 MiB limit, `noeviction` and no persistence. Schema caching was enabled. The orders page
had no result cache. A separate route verified cache misses and hits.

## Software

All applications used **PHP `8.5.14` ZTS**, FrankenPHP `1.14.2`, Caddy `2.11.9` and HttpSoft HTTP Message `1.1.6`. The
server image was the Debian Trixie production build `3.3.0`. The installed framework files matched the official `2.0.56`
tag and the local `22.0` revision.

| Component              | Version      | Source                                                                                                                                                                                                                                       |
| ---------------------- | ------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Yii                    | `2.0.56`     | [`01d2550b0f`](https://github.com/yiisoft/yii2/commit/01d2550b0fd1b8e3d63711bbeaead3994cef90a3), [Composer split](https://github.com/yiisoft/yii2-framework/commit/be7a5f214cd932e5fb6269f745dd38459c6e9665)                                 |
| Yii                    | `22.0.x-dev` | [`7d7658128b`](https://github.com/yiisoft/yii2/commit/7d7658128bbf2af8b8d924079d1035f774e5e08f)                                                                                                                                              |
| Adapter and PSR Bridge | `0.7.0`      | [Adapter `2da92f0d65`](https://github.com/yii2-extensions/franken-php/commit/2da92f0d65f21e83e134873dba259eb1e25e3514), [Bridge `06f97906d8`](https://github.com/yii2-extensions/psr-bridge/commit/06f97906d8e3fe021a94c426ef616aa1533ea708) |
| Adapter and PSR Bridge | `0.6.2`      | [Adapter `f63e0b5558`](https://github.com/yii2-extensions/franken-php/commit/f63e0b5558e51fe599e969c40014a17efa81c792), [Bridge `d93c531f1a`](https://github.com/yii2-extensions/psr-bridge/commit/d93c531f1ab64e9e679ab2b90a782b2a7e195ac2) |

The three Docker images were pinned by digest.

```text
ghcr.io/yii2-extensions/frankenphp@sha256:2a30d1b546236aba42723c0f3f79dde3704eb3130c484d0477ac8fd3fec41f41
postgres@sha256:5bf055c7e002b432aea71501b03b09c53097f68e4456a87529efb48637fae579
valkey/valkey@sha256:48332870af354a799964c0012ae1194a0bf2bf894eb508f945810596dc2d8d11
```

### Production settings

Both modes used `YII_ENV=prod`, `YII_DEBUG=false`, `GOMAXPROCS=2`, access logging and a 1,000-request native thread
limit. PHP had a 256 MiB memory limit, a 256 MiB OPcache with timestamp validation off and JIT disabled.

- **Classic** ran two PHP threads (`num_threads 2`, `max_threads 2`). Each request booted a native Yii application and
  called `run()` without the adapter or bridge.
- **Worker** ran two workers and the required non-worker PHP thread (`num_threads 1`, `max_threads 3`). The runner
  reused the application, called `handle()`, emitted the response and called `finalize()`. The bridge kept `db` and
  `cache` between requests. `MAX_REQUESTS=1000` also limited each worker. Timings include restarts during the run.

Both modes used strict session IDs and HttpOnly, SameSite=Lax cookies. In worker mode the bridge handled session cookies
with native PHP cookie emission disabled. Both modes recorded application starts, thread IDs and request counts in a
memory-backed file during measurement.

## Host and load generator

The host was a Ryzen 5 5600X (6 cores, 12 threads, 15.5 GiB usable RAM) running Omarchy Linux `7.3.11-2-omarchy` and
Docker `29.10.2` with cgroup v2. It used `amd-pstate-epp`, the `powersave` governor and no boost. SMT siblings remained
available to the desktop.

| Process            | Logical CPUs | Memory limit |
| ------------------ | ------------ | -----------: |
| FrankenPHP and Yii | 2, 3         |    1,536 MiB |
| PostgreSQL         | 1            |      768 MiB |
| Valkey             | 0            |      256 MiB |
| Load generator     | 4, 5         |         Host |
| Observer           | 0            |         Host |

Service containers had a limit of 384 processes each and no swap. PHP `8.5.13` CLI coordinated the tests. The server
used PHP `8.5.14` ZTS throughout.

### Request schedule

For each run we signed in through the form with 96 accounts, kept separate cookies, checked the accounts six at a time
and waited for three quiet seconds. The local
[wrkx client](https://github.com/devhands-io/wrkx/tree/bec57539360771bedc2fc63a48e3746f1b7a9975) used eight threads,
eight persistent HTTP/1.1 connections to loopback, identity encoding and a five-second timeout.

A Lua script scheduled request `i` from zero at `floor(i × 1,000,000 / rate)` microseconds on a monotonic clock. It
assigned user `1 + i % 96` and allowed one request in flight per connection. Each run used a 16-second warmup at the
target rate, a 250 ms gap and 30 measured seconds. We scheduled 570, 1,440 or 3,600 requests at 19, 48 or 120 requests/s
respectively. Afterward we verified every user's visit count and checked that an anonymous visitor still had no access.

### Order and pairing

Only one deployment ran at a time. For Yii `2.0.56`, A is classic, B is worker `0.7.0` and E is worker `0.6.2`. For Yii
`22.0`, the equivalent cases are C, D and F. We reversed the order for the middle rate in each block.

| Block | Rates in order (requests/s) | First and third rates | Middle rate |
| ----- | --------------------------- | --------------------- | ----------- |
| 1     | 48, 19, 120                 | A B E F D C           | C D F E B A |
| 2     | 120, 19, 48                 | C D F E B A           | A B E F D C |
| 3     | 19, 48, 120                 | E B A C D F           | F D C A B E |
| 4     | 120, 48, 19                 | F D C A B E           | E B A C D F |

## Validation

Each case passed 57 HTTP checks before timing. Six clients sharing a session incremented its counter from 1 to 7 without
losing an update. Six independent sessions retained separate state. A separate run of 2,112 requests per case verified
both executors, fresh classic applications and worker recycling.

The client rejected ten deliberately incorrect responses at each rate. A separate static endpoint served 3,420 responses
of 128 KiB at 180 requests/s to check generator capacity.

We set aside 16 preliminary pilots. One setup left a worker idle. In another, a process exited before the observer
verified its counters. We grouped account checks and verified database processes at counter attachment. All 18 final
pilots used a full warmup and three seconds of traffic. The tables exclude all controls and pilots.

### Which runs counted

- All eight client threads had to calibrate. Every slot required a valid HTTP 200 response with the correct account,
  visits, page, rows, total and form. Transport errors, overlapping requests for one session, unfinished warmup traffic
  and a growing backlog invalidated a run. Each server event had to fit a client request interval.
- Dispatch lag had to stay below one request interval, with p99 at most 2 ms. Adjacent dispatches had to be at least a
  quarter interval apart. We allowed up to 10 ms of clock drift.
- We rejected background activity above 0.85 CPU cores, temperature at or above 83 °C, a client core at or above 80%,
  CPU throttling and out-of-memory events. The limits were 4,096 pages swapped in, 1,024 swapped out and 200 ms of I/O
  pressure per second.
- An isolated timing or telemetry failure allowed one fresh deployment. Slow valid runs stayed in the sample. No
  measured window was excluded.

### Measurement limits

Latency percentiles use the nearest rank. CPU time comes from cgroup `cpu.stat` deltas through the last response and a
50 ms closing delay. We summed memory use across processes in each service once a second and took the median. Each
service needed at least 24 of 30 readings. Linux `perf stat` counted user-mode cycles and instructions together on the
initial processes and their descendants. Counters had to start within 5 ms of the boundary and run at least 99% of the
time. CPU time includes kernel work. During these runs the counters covered 100% of the time they were enabled. The
highest p99 dispatch lag was 0.958 ms.

These are short local runs on warm data. At 19 requests/s only five observations fall above the p99 rank per run. Treat
the tails as descriptive. Network distance, TLS, storage and connection lifetimes can change the results.

[Back to documentation](../README.md#documentation)
