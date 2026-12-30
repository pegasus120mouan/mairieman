'use strict';

document.addEventListener('DOMContentLoaded', function () {
  if (!window.ApexCharts || !window.dashboardCharts) {
    return;
  }

  const colors = {
    green: '#11770A',
    orange: '#F9580A',
    muted: '#8592a3',
  };

  function renderBarChart(selector, rows, color, horizontal) {
    const el = document.querySelector(selector);

    if (!el || !rows.length) {
      return;
    }

    const chart = new ApexCharts(el, {
      chart: {
        type: 'bar',
        height: 320,
        toolbar: { show: false },
        fontFamily: 'Public Sans',
      },
      series: [
        {
          name: 'Tickets',
          data: rows.map(function (row) {
            return row.total;
          }),
        },
      ],
      colors: [color],
      plotOptions: {
        bar: {
          horizontal: horizontal,
          borderRadius: 4,
          columnWidth: '45%',
          barHeight: '55%',
        },
      },
      dataLabels: { enabled: false },
      xaxis: {
        categories: rows.map(function (row) {
          return row.label;
        }),
        labels: {
          style: { colors: colors.muted, fontSize: '12px' },
        },
      },
      yaxis: {
        labels: {
          style: { colors: colors.muted, fontSize: '12px' },
        },
      },
      grid: {
        borderColor: '#eceef1',
        strokeDashArray: 4,
      },
      tooltip: {
        y: {
          formatter: function (value) {
            return value + ' ticket' + (value > 1 ? 's' : '');
          },
        },
      },
    });

    chart.render();
  }

  renderBarChart('#chartAgentsPerformants', window.dashboardCharts.agents || [], colors.green, true);
  renderBarChart('#chartTicketsServices', window.dashboardCharts.services || [], colors.orange, false);
  renderBarChart('#chartTicketsPrestations', window.dashboardCharts.prestations || [], colors.green, true);
});
