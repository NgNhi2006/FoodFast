<span class="ops-status state-{{ $status }}">{{ \App\Support\OrderOperations::STATUSES[$status] ?? \App\Support\OrderOperations::PAYMENTS[$status] ?? $status }}</span>
