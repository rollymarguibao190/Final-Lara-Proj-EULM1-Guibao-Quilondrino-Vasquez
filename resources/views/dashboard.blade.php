<x-app-layout>
    <div class="max-w-5xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Dashboard</h1>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            @foreach ($cards as $label => $total)
                <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4">
                    <p class="text-sm">{{ $label }}</p>
                    <p class="text-3xl font-bold">{{ $total }}</p>
                </div>
            @endforeach
        </div>

        <div class="bg-white shadow rounded-lg p-4">
            <canvas id="statusChart"></canvas>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            new Chart(document.getElementById('statusChart'), {
                type: 'bar',
                data: {
                    labels: @js($byStatus->keys()),
                    datasets: [{ label: 'Events by status', data: @js($byStatus->values()) }],
                },
                options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
            });
        });
    </script>
</x-app-layout>