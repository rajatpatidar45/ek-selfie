<?php

namespace App\View\Components;

use Illuminate\View\Component;

class NineBySixteenImage extends Component
{
    public $name;
    public $url;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($name = "", $url = "/images/placeholder-portrait-9-16.jpeg")
    {
        $this->name = $name;
        $this->url = $url;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.nine-by-sixteen-image');
    }
}
