
$(function () {
  'use strict'

  var ticksStyle = {
    fontColor: '#495057',
    fontStyle: 'bold'
  }

  var mode = 'index'
  var intersect = true

  var $salesChart = $('#total-chart')
  // eslint-disable-next-line no-unused-vars
  var salesChart = new Chart($salesChart, {
    type: 'bar',
    data: {
      labels: ['AD', 'LD', 'DFR', 'Livestock'],
      datasets: [
        {
          backgroundColor: '#228B22',
          borderColor: '#228B22',
          data: [1000, 2000, 3000, 2500]
        },
        {
          backgroundColor: '#FF4500',
          borderColor: '#FF4500',
          data: [700, 1700, 2700, 2000]
        }
      ]
    },
    options: {
      maintainAspectRatio: false,
      tooltips: {
        mode: mode,
        intersect: intersect
      },
      hover: {
        mode: mode,
        intersect: intersect
      },
      legend: {
        display: false
      },
      scales: {
        yAxes: [{
          // display: false,
          gridLines: {
            display: true,
            lineWidth: '41px',
            lineHeight:'41px',
            color: 'rgba(0, 0, 0, .2)',
            zeroLineColor: '#008080',
          },
          ticks: $.extend({
            beginAtZero: true,
            callback: function (value) {
              if (value >= 1000) {
                value /= 1000
                value += 'k'
              }

              return value
            }
          }, ticksStyle)
        }],
        xAxes: [{
          //display: true,
          gridLines: {
            display: true,
            lineWidth: '41px',
            lineHeight:'41px',
            color: 'rgba(0, 0, 0, .2)',
            zeroLineColor: '#008080',
          },
          ticks: ticksStyle
        }]
      }
    }
  })

  var $visitorsChart = $('#visitors-chart')
  // eslint-disable-next-line no-unused-vars
  var visitorsChart = new Chart($visitorsChart, {
    data: {
      labels: ['Bole', 'Yeka', 'Arada', 'Gulale', 'Kirkos', 'Lemi Kura'],
      datasets: [{
        type: 'line',
        data: [8, 2, 4, 17, 11, 18],
        backgroundColor: 'transparent',
        borderColor: '#FFA500',
        pointBorderColor: '#FFA500',
        pointBackgroundColor: '#228B22',
        fill: false,
        pointHoverBackgroundColor: '#007bff',
        pointHoverBorderColor    : '#007bff'
      }
     ]
    },
    options: {
      maintainAspectRatio: false,
      tooltips: {
        mode: mode,
        intersect: intersect
      },
      hover: {
        mode: mode,
        intersect: intersect
      },
      legend: {
        display: false
      },
      scales: {
        yAxes: [{
          // display: false,
          gridLines: {
            display: true,
            lineWidth: '4px',
            color: 'rgba(0, 0, 0, .2)',
            zeroLineColor: '#008080'
          },
          ticks: $.extend({
            beginAtZero: true,
            suggestedMax: 20
          }, ticksStyle)
        }],
        xAxes: [{
          display: true,
          gridLines: {
            display: false
          },
          ticks: ticksStyle
        }]
      }
    }
  })


    //-------------
    //- PIE CHART -
    //-------------
    
    var donutData        = {
      labels: [
          'AD',
          'LD',
          'DFR',
      ],
      datasets: [
        {
          data: [600,500,400],
          backgroundColor : ['#00c0ef', '#3c8dbc', '#6A5ACD'],
        }
      ]
    }

    var pieChartCanvas = $('#pieChart').get(0).getContext('2d')
    var pieData        = donutData;
    var pieOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
 //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(pieChartCanvas, {
      type: 'pie',
      data: pieData,
      options: pieOptions
    })



    var complainData        = {
      labels: [
          'Remarked Complain',
          'UnRemarked Complain',
      ],
      datasets: [
        {
          data: [500,400],
          backgroundColor : [ '#00a65a', '#f39c12'],
        }
      ]
    }
    var pieChart = $('#complain').get(0).getContext('2d')
    var pieData        = complainData;
    var pieOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }

    
   
    new Chart(pieChart, {
      type: 'pie',
      data: pieData,
      options: pieOptions
    })
})

// lgtm [js/unused-local-variable]
