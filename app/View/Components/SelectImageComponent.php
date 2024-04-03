<?php

namespace App\View\Components;

use Illuminate\View\Component;

class SelectImageComponent extends Component
{
    public $name;
    public $url;
    public $accept;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($name = "", $url = "/images/placeholder-1-1.jpg", $accept = "image/*")
    {
        $this->name = $name;
        $this->url = $url;
        $this->accept = $accept;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('components.select-image-component');
    }
}
